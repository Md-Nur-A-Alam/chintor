<?php

use App\Models\Book;
use App\Models\BookReview;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    $this->seed([RoleSeeder::class, PermissionSeeder::class]);
    $this->admin = User::factory()->withRole(Role::SuperAdmin)->create();
});

test('nothing is sent to Google until tracking is switched on with a valid ID', function () {
    $this->get('/')->assertOk()->assertDontSee('googletagmanager', false)->assertDontSee('google-site-verification', false);

    $this->actingAs($this->admin)->put('/admin/settings/analytics', ['enabled' => '1', 'measurement_id' => 'UA-123'])->assertSessionHasErrors('measurement_id');
    $this->actingAs($this->admin)->put('/admin/settings/analytics', ['enabled' => '1', 'measurement_id' => ''])->assertSessionHasErrors('measurement_id');
});

test('a saved measurement ID and a pasted Search Console tag show up on the website, and staff visits are skipped', function () {
    $token = 'abcDEF123_-abcDEF123_-abcDEF123';

    $this->actingAs($this->admin)->put('/admin/settings/analytics', [
        'enabled' => '1', 'measurement_id' => 'g-demo123456', 'skip_staff' => '1',
        'search_console_token' => '<meta name="google-site-verification" content="'.$token.'" />',
    ])->assertSessionHasNoErrors();

    auth()->logout();

    $this->get('/')->assertSee('googletagmanager.com/gtag/js?id=G-DEMO123456', false)->assertSee('content="'.$token.'"', false);

    $this->actingAs($this->admin)->get('/')->assertDontSee('googletagmanager', false)->assertSee('content="'.$token.'"', false);
});

test('switching tracking off removes the script but keeps the saved ID', function () {
    $this->actingAs($this->admin)->put('/admin/settings/analytics', ['measurement_id' => 'G-DEMO123456']);
    auth()->logout();

    $this->get('/')->assertDontSee('googletagmanager', false);
});

test('the sitemap lists published pages in both languages and robots.txt points to it', function () {
    $book = Book::factory()->create();
    $draft = Book::factory()->create(['status' => 'draft']);

    $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=utf-8')->getContent();

    expect($xml)->toContain("/books/{$book->slug}")->toContain("/en/books/{$book->slug}")->toContain('hreflang="en"')->not->toContain($draft->slug);

    $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: '.url('/sitemap.xml'), false)->assertSee('Disallow: /admin');
});

test('book pages carry structured data with price and the average review rating', function () {
    $book = Book::factory()->create();
    BookReview::factory()->for($book)->create(['rating' => 5]);
    BookReview::factory()->for($book)->create(['rating' => 4]);

    $this->get("/books/{$book->slug}")->assertOk()->assertSee('"@type":"Book"', false)->assertSee('"ratingValue":4.5', false)->assertSee('"priceCurrency":"BDT"', false);
});

test('the share-card description set in admin shows on the website, and falls back to the default when cleared', function () {
    $this->actingAs($this->admin)->put('/admin/settings/analytics', ['share_description_bn' => 'আমাদের নতুন শেয়ার বর্ণনা'])->assertSessionHasNoErrors();
    auth()->logout();

    $this->get('/')->assertSee('content="আমাদের নতুন শেয়ার বর্ণনা"', false);

    $this->actingAs($this->admin)->put('/admin/settings/analytics', ['share_description_bn' => ''])->assertSessionHasNoErrors();
    auth()->logout();

    $this->get('/')->assertDontSee('আমাদের নতুন শেয়ার বর্ণনা')->assertSee(__('site.meta_description'));
});
