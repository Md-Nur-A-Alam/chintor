<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed([RoleSeeder::class, PermissionSeeder::class]);
    $this->staff = User::factory()->withRole(Role::SalesExecutive)->create(['phone' => '+8801812345678']);
});

test('staff can open their profile and the sidebar links to it', function () {
    $this->actingAs($this->staff)->get(route('admin.dashboard'))->assertSee(route('admin.profile.edit'), false);
    $this->actingAs($this->staff)->get(route('admin.profile.edit'))->assertOk()->assertSee($this->staff->name);
});

test('staff update their details but never the sign-in phone', function () {
    $this->actingAs($this->staff)->put(route('admin.profile.update'), [
        'name' => 'Karim Hossain', 'email' => 'Karim@Example.com', 'phone' => '01999999999', 'designation' => 'Boss',
    ])->assertSessionHasNoErrors();

    expect($this->staff->fresh())
        ->name->toBe('Karim Hossain')
        ->email->toBe('karim@example.com')
        ->phone->toBe('+8801812345678')
        ->designation->not->toBe('Boss');
});

test('staff can set and remove a profile picture', function () {
    Storage::fake('public');

    $this->actingAs($this->staff)->put(route('admin.profile.update'), [
        'name' => $this->staff->name,
        'avatar' => UploadedFile::fake()->createWithContent('me.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==')),
    ])->assertSessionHasNoErrors();

    expect($this->staff->fresh()->avatar_url)->not->toBeNull();

    $this->actingAs($this->staff)->put(route('admin.profile.update'), ['name' => $this->staff->name, 'remove_avatar' => '1']);

    expect($this->staff->fresh()->avatar_url)->toBeNull();
});

test('changing the password needs the current one', function () {
    $this->staff->forceFill(['password' => 'old-secret-1'])->save();

    $this->actingAs($this->staff)->put(route('admin.profile.password'), ['current_password' => 'wrong', 'password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1'])
        ->assertSessionHasErrorsIn('password', 'current_password');

    $this->actingAs($this->staff)->put(route('admin.profile.password'), ['current_password' => 'old-secret-1', 'password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1'])
        ->assertSessionHasNoErrors();

    expect(Hash::check('new-secret-1', $this->staff->fresh()->password))->toBeTrue();
});

test('the profile opens as a read-only identity card with an edit button', function () {
    $this->actingAs($this->staff)->get(route('admin.profile.edit'))
        ->assertOk()
        ->assertSee($this->staff->name)
        ->assertSee('প্রোফাইল এডিট করুন')
        ->assertSee($this->staff->phone);
});
