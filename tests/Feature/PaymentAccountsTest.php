<?php

use App\Enums\PaymentMethod;
use App\Models\Book;
use App\Models\DeliveryZone;
use App\Models\PaymentAccount;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed([RoleSeeder::class, PermissionSeeder::class]);
});

test('staff attach a QR code to a payment account', function () {
    Storage::fake('uploads');
    $admin = User::factory()->withRole(Role::SuperAdmin)->create();

    $this->actingAs($admin)->post('/admin/payment-accounts', [
        'method' => 'nagad',
        'account_type' => 'personal',
        'account_number' => '01800000000',
        'account_name' => 'Chintor',
        'is_active' => '1',
        'qr_code_file' => UploadedFile::fake()->createWithContent('qr.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==')),
    ])->assertSessionHasNoErrors();

    $account = PaymentAccount::sole();
    expect($account->qr_code_url)->not->toBeNull();

    $this->actingAs($admin)->put("/admin/payment-accounts/{$account->id}", [
        'method' => 'nagad', 'account_type' => 'personal', 'account_number' => '01800000000', 'account_name' => 'Chintor', 'is_active' => '1',
    ])->assertSessionHasNoErrors();
    expect($account->fresh()->qr_code_url)->toBe($account->qr_code_url);

    $this->actingAs($admin)->put("/admin/payment-accounts/{$account->id}", [
        'method' => 'nagad', 'account_type' => 'personal', 'account_number' => '01800000000', 'account_name' => 'Chintor', 'is_active' => '1', 'qr_code_remove' => '1',
    ]);
    expect($account->fresh()->qr_code_url)->toBeNull();
});

test('checkout asks for the payment method first and shows only methods with an account', function () {
    DeliveryZone::factory()->create();
    $book = Book::factory()->create();
    PaymentAccount::factory()->create(['method' => PaymentMethod::Bkash, 'account_number' => '01811111111', 'qr_code_url' => 'https://example.com/bkash-qr.png']);
    PaymentAccount::factory()->create(['method' => PaymentMethod::Nagad, 'account_number' => '01822222222']);

    $this->get("/books/{$book->slug}/order?format=print")
        ->assertOk()
        ->assertSee(__('site.checkout.choose_method'))
        ->assertSee('value="bkash"', false)
        ->assertSee('value="nagad"', false)
        ->assertDontSee('value="upay"', false)
        ->assertSee('https://example.com/bkash-qr.png', false)
        ->assertSee(__('site.checkout.send_money_hint', ['method' => PaymentMethod::Bkash->label()]));
});
