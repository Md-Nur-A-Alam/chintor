<?php

use App\Enums\OrderStatus;
use App\Models\Book;
use App\Models\Course;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\HomePageContent;
use App\Services\SiteFeatures;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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

test('the book list can be filtered by search, class, format and running discounts, and sorted by price', function () {
    Storage::fake('local');
    Storage::disk('local')->put('ebooks/test/book.pdf', '%PDF-1.4 test');
    $maths = Book::factory()->create(['title' => ['bn' => 'গণিতের বই', 'en' => 'Maths Book'], 'class_from' => 3, 'class_to' => 5, 'regular_price' => 500, 'discounted_price' => null]);
    $sale = Book::factory()->create(['title' => ['bn' => 'ছাড়ের বই', 'en' => 'Sale Book'], 'class_from' => 6, 'class_to' => 8, 'regular_price' => 300, 'discounted_price' => 200, 'discount_ends_at' => now()->addDay()]);
    $ebook = Book::factory()->withEbook()->create(['title' => ['bn' => 'ই-বইটি', 'en' => 'Digital Book'], 'sells_print' => false, 'class_from' => null]);

    $this->get('/books')->assertOk()->assertSee('গণিতের বই')->assertSee('ছাড়ের বই');
    $this->get('/books?q=maths')->assertSee('গণিতের বই')->assertDontSee('ছাড়ের বই');
    $this->get('/books?class=7')->assertSee('ছাড়ের বই')->assertDontSee('গণিতের বই')->assertDontSee('ই-বইটি');
    $this->get('/books?discount=1')->assertSee('ছাড়ের বই')->assertDontSee('গণিতের বই');
    $this->get('/books?format=ebook')->assertSee('ই-বইটি')->assertDontSee('গণিতের বই');
    $this->get('/books?q=nothing-matches')->assertOk()->assertSee(__('site.book.filter.none_found'));

    $ordered = $this->get('/books?sort=price_asc')->getContent();
    expect(strpos($ordered, 'ছাড়ের বই'))->toBeLessThan(strpos($ordered, 'গণিতের বই'));
});

test('the book page shows why to buy it, and counts only real sales', function () {
    $book = Book::factory()->create([
        'highlights' => ['bn' => ['হাতে লেখা ডায়েরির মতো পাতা'], 'en' => []],
        'learnings' => ['bn' => ['দ্রুত হিসাবের কৌশল'], 'en' => []],
        'audience' => ['bn' => ['৩য়–৫ম শ্রেণির শিক্ষার্থী'], 'en' => []],
    ]);

    $this->get(route('books.show', $book))
        ->assertOk()
        ->assertSee(__('site.book.why'))
        ->assertSee('হাতে লেখা ডায়েরির মতো পাতা')
        ->assertSee('দ্রুত হিসাবের কৌশল')
        ->assertSee('৩য়–৫ম শ্রেণির শিক্ষার্থী')
        ->assertSee(__('site.book.rating_none'));

    foreach ([[OrderStatus::Confirmed, 12], [OrderStatus::PendingVerification, 50]] as [$status, $quantity]) {
        $order = Order::forceCreate([
            'ulid' => (string) Str::ulid(), 'reference' => 'CH-'.Str::random(8), 'customer_name' => 'ক্রেতা', 'phone' => '01712345678',
            'shipping_address' => 'ঢাকা', 'district' => 'ঢাকা', 'status' => $status, 'subtotal' => 100 * $quantity, 'total' => 100 * $quantity,
        ]);
        OrderItem::create(['order_id' => $order->id, 'book_id' => $book->id, 'format' => 'print', 'title_snapshot' => 'x', 'unit_price' => 100, 'quantity' => $quantity, 'line_total' => 100 * $quantity]);
    }

    expect($book->copiesSold())->toBe(12);
});

test('staff can upload a preview PDF and page images, and the book page offers them', function () {
    Storage::fake('uploads');
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
    $admin = User::factory()->withRole(Role::SuperAdmin)->create();
    $book = Book::factory()->create();

    $payload = [
        'slug' => $book->slug, 'title' => ['bn' => 'প্রিভিউ বই', 'en' => ''], 'sale_formats' => 'print', 'regular_price' => 300, 'stock_quantity' => 5, 'status' => 'published',
        'preview_pdf_file' => UploadedFile::fake()->create('preview.pdf', 200, 'application/pdf'),
    ];

    $this->actingAs($admin)->put(route('admin.books.update', $book), $payload)->assertSessionHasNoErrors();

    $book->refresh();
    expect($book->preview_pdf_path)->not->toBeNull();
    Storage::disk('uploads')->assertExists($book->preview_pdf_path);
    $this->get(route('books.show', $book))->assertOk()->assertSee(__('site.book.preview_pdf'));

    $tooMany = array_map(fn (int $n) => UploadedFile::fake()->create("p{$n}.jpg", 20, 'image/jpeg'), range(1, 11));
    $this->actingAs($admin)->put(route('admin.books.update', $book), [...$payload, 'preview_pdf_file' => null, 'sample_images' => $tooMany])->assertSessionHasErrors('sample_images');
});

test('staff can add YouTube preview videos to a book and the book page shows them', function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
    $admin = User::factory()->withRole(Role::SuperAdmin)->create();
    $book = Book::factory()->create();

    $payload = [
        'slug' => $book->slug, 'title' => ['bn' => 'ভিডিও বই', 'en' => ''], 'sale_formats' => 'print', 'regular_price' => 300, 'stock_quantity' => 5, 'status' => 'published',
    ];

    $this->actingAs($admin)->put(route('admin.books.update', $book), [...$payload, 'preview_videos' => "https://youtu.be/dQw4w9WgXcQ\nhttps://www.youtube.com/watch?v=aqz-KE-bpKQ"])->assertSessionHasNoErrors();

    expect($book->fresh()->previewVideoIds())->toBe(['dQw4w9WgXcQ', 'aqz-KE-bpKQ']);
    $this->get(route('books.show', $book))->assertOk()->assertSee('i.ytimg.com/vi/dQw4w9WgXcQ', false);

    $this->actingAs($admin)->put(route('admin.books.update', $book), [...$payload, 'preview_videos' => 'https://example.com/not-youtube'])->assertSessionHasErrors('preview_videos');
});

test('the book form shows the video field with its saved links and styled file pickers', function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
    $admin = User::factory()->withRole(Role::SuperAdmin)->create();
    $book = Book::factory()->create(['preview_videos' => ['https://youtu.be/dQw4w9WgXcQ'], 'sample_pages' => ['https://example.com/a.webp', 'https://example.com/b.webp']]);

    $this->actingAs($admin)->get(route('admin.books.edit', $book))
        ->assertOk()
        ->assertSee('ভিডিও প্রিভিউ — ইউটিউব লিংক')
        ->assertSee('dQw4w9WgXcQ', false)
        ->assertSee('b.webp', false)
        ->assertSee('ফাইল বাছুন')
        ->assertDontSee('rows="2" />', false);
});
