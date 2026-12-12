<?php

use Cse\Models\Admin;
use Cse\Models\Progress;

beforeEach(function () {
    auth()->forgetGuards();
});

it('sends a visitor who is not signed in to the CSE login, not Chintor\'s', function () {
    $this->get('/cse')->assertRedirect(route('cse.login'));
    $this->get('/cse/bank')->assertRedirect(route('cse.login'));
    $this->get('/cse/materials/os/OS.pdf')->assertRedirect(route('cse.login'));
    $this->put('/cse/progress/answers', ['data' => []])->assertRedirect(route('cse.login'));
});

it('shows a login page that has no menu and asks not to be indexed', function () {
    $this->get('/cse/login')
        ->assertOk()
        ->assertSee('noindex, nofollow', false)
        ->assertDontSee(route('cse.jobs'), false);
});

it('signs in with the right details and returns to the page that was asked for', function () {
    Admin::factory()->create(['email' => 'me@example.com', 'password' => 'a-long-password']);

    $this->get('/cse/bank');
    $this->post('/cse/login', ['email' => 'me@example.com', 'password' => 'a-long-password'])->assertRedirect(url('/cse/bank'));

    $this->assertAuthenticated('cse');
});

it('rejects a wrong password', function () {
    Admin::factory()->create(['email' => 'me@example.com', 'password' => 'a-long-password']);

    $this->post('/cse/login', ['email' => 'me@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');

    $this->assertGuest('cse');
});

it('does not accept a Chintor-style login: only CSE admins sign in', function () {
    $this->post('/cse/login', ['email' => 'nobody@example.com', 'password' => 'whatever-long'])->assertSessionHasErrors('email');
});

it('signs out', function () {
    $this->actingAs(Admin::factory()->create(), 'cse')->post('/cse/logout')->assertRedirect(route('cse.login'));

    $this->assertGuest('cse');
});

it('saves progress for the signed-in admin and hands it back on the next page', function () {
    $admin = Admin::factory()->create();

    $this->actingAs($admin, 'cse')->putJson('/cse/progress/answers', ['data' => ['12' => 2, 'l5' => 0]])->assertOk();
    $this->putJson('/cse/progress/answers', ['data' => ['12' => 3]])->assertOk();

    expect(Progress::query()->where('admin_id', $admin->id)->where('key', 'answers')->count())->toBe(1)
        ->and(Progress::query()->where('key', 'answers')->first()->data)->toBe(['12' => 3]);

    $this->get('/cse')->assertOk()->assertSee('window.cseProgress', false)->assertSee('answers', false);
});

it('rejects an unknown progress key and oversized data', function () {
    $this->actingAs(Admin::factory()->create(), 'cse')->putJson('/cse/progress/anything', ['data' => []])->assertNotFound();
    $this->putJson('/cse/progress/done', ['data' => array_fill(0, 40000, 'a-long-topic-key-here')])->assertStatus(413);
});

it('creates an admin from the command line and resets its password', function () {
    $this->artisan('cse:create-admin', ['--name' => 'Owner', '--email' => 'owner@example.com', '--password' => 'long-enough-password'])->assertSuccessful();
    $this->artisan('cse:create-admin', ['--name' => 'Owner', '--email' => 'owner@example.com', '--password' => 'another-long-password'])->assertSuccessful();

    expect(Admin::query()->where('email', 'owner@example.com')->count())->toBe(1);
    $this->post('/cse/login', ['email' => 'owner@example.com', 'password' => 'another-long-password']);
    $this->assertAuthenticated('cse');
    $this->artisan('cse:create-admin', ['--name' => 'x', '--email' => 'not-an-email'])->assertFailed();
});
