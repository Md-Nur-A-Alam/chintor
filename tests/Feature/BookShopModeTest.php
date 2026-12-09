<?php

use App\Models\Book;
use App\Models\Course;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\HomePageContent;
use App\Services\SiteFeatures;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    $this->seed([RoleSeeder::class, PermissionSeeder::class]);
});

function sellCourses(bool $on): void
{
    app(SiteFeatures::class)->update(['courses' => $on, 'books' => true, 'videos' => true, 'arena' => true]);
}

test('with course selling off, course pages answer 404 and their links disappear', function () {
    $course = Course::factory()->create();
    sellCourses(false);

    foreach (['/courses', "/courses/{$course->slug}", '/programs', '/teachers', '/start', '/en/courses'] as $url) {
        $this->get($url)->assertNotFound();
    }

    $this->get('/')
        ->assertOk()
        ->assertSee(__('site.home.book_shop.headline'))
        ->assertSee(__('site.cta.buy_books'))
        ->assertDontSee(url('/courses'))
        ->assertDontSee(url('/start'));
});

test('switching course selling back on restores the pages', function () {
    sellCourses(false);
    sellCourses(true);

    $this->get('/courses')->assertOk();
    $this->get('/')->assertSee(__('site.home.headline'))->assertSee(url('/start'));
});

test('in book-shop mode books lead the homepage and saved hero buttons into hidden parts are dropped', function () {
    $admin = User::factory()->withRole(Role::SuperAdmin)->create();
    Book::factory()->create(['title' => ['bn' => 'তুতুলের অঙ্ক খাতা']]);

    $this->actingAs($admin)->put('/admin/homepage', [
        'buttons' => [
            ['label' => ['bn' => 'কোর্সে ভর্তি'], 'url' => '/courses', 'style' => 'primary'],
            ['label' => ['bn' => 'অলিম্পিয়াড দেখো'], 'url' => '/math-olympiad', 'style' => 'secondary'],
        ],
        'sections' => collect(HomePageContent::SECTIONS)->map(fn () => ['visible' => '1'])->all(),
    ])->assertSessionHasNoErrors();

    sellCourses(false);

    expect(array_column(app(HomePageContent::class)->visibleSections(), 'key'))
        ->toContain('books')
        ->not->toContain('courses', 'programs', 'teachers', 'steps', 'why')
        ->and(app(HomePageContent::class)->visibleSections()[0]['key'])->toBe('books');

    $this->get('/')->assertSee('অলিম্পিয়াড দেখো')->assertDontSee('কোর্সে ভর্তি')->assertSee('তুতুলের অঙ্ক খাতা');
});

test('only staff who manage settings can switch website sections', function () {
    $marketing = User::factory()->withRole(Role::Marketing)->create();
    $admin = User::factory()->withRole(Role::SuperAdmin)->create();

    $this->actingAs($marketing)->get('/admin/settings/website-sections')->assertForbidden();

    $this->actingAs($admin)->put('/admin/settings/website-sections', ['features' => ['courses' => '0', 'books' => '1', 'videos' => '1', 'arena' => '0']])->assertRedirect();

    expect(app(SiteFeatures::class)->all())->toBe(['courses' => false, 'books' => true, 'videos' => true, 'arena' => false]);
    $this->get('/arena')->assertNotFound();
    $this->get('/learn')->assertOk();
});

test('with book selling off, book pages answer 404 and their links disappear', function () {
    $book = Book::factory()->create();
    app(SiteFeatures::class)->update(['courses' => true, 'books' => false, 'videos' => true, 'arena' => true]);

    foreach (['/books', "/books/{$book->slug}", '/track-order', '/en/books'] as $url) {
        $this->get($url)->assertNotFound();
    }

    $this->get('/')
        ->assertOk()
        ->assertSee(__('site.home.headline'))
        ->assertDontSee(url('/books'))
        ->assertDontSee(url('/track-order'));

    expect(array_column(app(HomePageContent::class)->visibleSections(), 'key'))->not->toContain('books', 'track_order');
});

test('with courses and books both off the site is the Math Olympiad guide', function () {
    $course = Course::factory()->create();
    Book::factory()->create();
    app(SiteFeatures::class)->update(['courses' => false, 'books' => false, 'videos' => true, 'arena' => true]);

    $keys = array_column(app(HomePageContent::class)->visibleSections(), 'key');

    expect($keys[0])->toBe('olympiad')
        ->and($keys)->not->toContain('books', 'courses', 'programs', 'cta', 'highlights');

    $this->get('/')
        ->assertOk()
        ->assertSee(__('site.home.guide.headline'))
        ->assertDontSee(url('/books'))
        ->assertDontSee(url('/start'));

    $this->get('/math-olympiad')->assertOk()->assertDontSee(url('/books'));
    $this->get('/math-olympiad/roadmap')->assertOk()->assertDontSee(url('/books'))->assertDontSee(url('/courses'));
    $this->get("/courses/{$course->slug}")->assertNotFound();
});

test('a missing books setting counts as on, so older saved settings keep the shop', function () {
    Setting::updateOrCreate(['key' => SiteFeatures::SettingKey], ['value' => ['courses' => false, 'videos' => true, 'arena' => true]]);
    Cache::forget('settings.features');

    expect(app(SiteFeatures::class)->enabled('books'))->toBeTrue();
    $this->get('/books')->assertOk();
});
