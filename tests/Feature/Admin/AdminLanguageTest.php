<?php

use App\Http\Middleware\AdminLanguage;
use App\Models\Role;
use App\Models\User;
use App\Support\AdminTranslator;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    $this->seed([RoleSeeder::class, PermissionSeeder::class]);
});

test('the admin panel is Bangla until English is chosen', function () {
    $admin = User::factory()->withRole(Role::SuperAdmin)->create();

    $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('ড্যাশবোর্ড')->assertSee('English');
});

test('choosing English is remembered in a cookie and translates the pages', function () {
    $admin = User::factory()->withRole(Role::SuperAdmin)->create();

    $this->actingAs($admin)
        ->from('/admin/settings/website-sections')
        ->post('/admin/language', ['locale' => 'en'])
        ->assertRedirect('/admin/settings/website-sections')
        ->assertCookie(AdminLanguage::Cookie, 'en');

    $this->actingAs($admin)
        ->withCookie(AdminLanguage::Cookie, 'en')
        ->get('/admin/settings/website-sections')
        ->assertOk()
        ->assertSee('Website sections')
        ->assertSee('Course selling')
        ->assertSee('বাংলা')
        ->assertDontSee('ওয়েবসাইটের অংশ');
});

test('the login page can be switched to English too', function () {
    $this->withCookie(AdminLanguage::Cookie, 'en')
        ->get('/admin/login')
        ->assertOk()
        ->assertSee('Staff sign-in')
        ->assertDontSee('স্টাফ লগইন');
});

test('only supported languages are accepted', function () {
    $this->post('/admin/language', ['locale' => 'fr'])->assertSessionHasErrors('locale');
});

test('translating leaves form values, links and scripts untouched', function () {
    $html = '<a href="/অ্যাডমিন" title="ড্যাশবোর্ড">ড্যাশবোর্ড</a><input value="ড্যাশবোর্ড" placeholder="খুঁজুন"><textarea>ড্যাশবোর্ড</textarea><script>var a = "ড্যাশবোর্ড";</script>';

    expect(AdminTranslator::translate($html))->toBe(
        '<a href="/অ্যাডমিন" title="Dashboard">Dashboard</a><input value="ড্যাশবোর্ড" placeholder="Search"><textarea>ড্যাশবোর্ড</textarea><script>var a = "ড্যাশবোর্ড";</script>'
    );
});

test('a phrase is only translated as a whole word and Bengali digits become Latin', function () {
    expect(AdminTranslator::translate('<p>নাম</p><p>নামের</p>'))->toBe('<p>Name</p><p>নামের</p>')
        ->and(AdminTranslator::translate('<p>৫টি অর্ডার</p>'))->toBe('<p>5 orders</p>');
});

test('a line that would end up half in each language stays in Bangla', function () {
    expect(AdminTranslator::translate('<p>আমাদের জনপ্রিয় বই</p>'))->toBe('<p>আমাদের জনপ্রিয় বই</p>');
});

test('text marked as no-translate is left alone', function () {
    expect(AdminTranslator::translate('<p>ড্যাশবোর্ড</p><!--no-translate--><p>ড্যাশবোর্ড</p><!--/no-translate-->'))
        ->toBe('<p>Dashboard</p><!--no-translate--><p>ড্যাশবোর্ড</p><!--/no-translate-->');
});
