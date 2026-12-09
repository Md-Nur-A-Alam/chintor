<?php

use App\Http\Middleware\AdminLanguage;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;

test('the bulk upload pages read in English when the admin language is English', function () {
    $this->seed([RoleSeeder::class, PermissionSeeder::class]);
    $admin = User::factory()->withRole(Role::SuperAdmin)->create();

    foreach (['videos', 'questions', 'books'] as $type) {
        $this->actingAs($admin)->withCookie(AdminLanguage::Cookie, 'en')->get("/admin/bulk-import/{$type}")
            ->assertOk()->assertSee('Download the sample file')->assertDontSee('নমুনা ফাইল নামান');
    }
});
