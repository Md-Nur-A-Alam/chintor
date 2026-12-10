<?php

use App\Enums\BookFormat;
use App\Models\Book;
use App\Models\Coupon;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    $this->seed([RoleSeeder::class, PermissionSeeder::class]);
    DeliveryZone::factory()->create(['charge' => 130]);
});

/**
 * @param  array<string, mixed>  $overrides
 */
function couponOrder(array $overrides = []): array
{
    return [
        'customer_name' => 'Rahim',
        'phone' => '01712345678',
        'payment_method' => 'bkash',
        'sender_number' => '01712345678',
        'transaction_id' => 'TRX'.fake()->unique()->numberBetween(1000, 99999),
        'format' => 'print',
        'quantity' => 1,
        'shipping_address' => 'Road 1',
        'district' => 'Dhaka',
        ...$overrides,
    ];
}

test('a discount with an end time shows a countdown and returns to the regular price afterwards', function () {
    $book = Book::factory()->create(['regular_price' => 450, 'discounted_price' => 380, 'discount_ends_at' => now()->addDays(2)]);

    expect($book->priceFor(BookFormat::Print))->toBe(380);
    $this->get("/books/{$book->slug}")->assertOk()->assertSee('role="timer"', false);

    $this->travel(3)->days();

    expect($book->fresh()->priceFor(BookFormat::Print))->toBe(450);
    $this->get("/books/{$book->slug}")->assertDontSee('role="timer"', false);
});

test('a discount that has not started yet is not applied, and one with no dates keeps running', function () {
    $later = Book::factory()->create(['discount_starts_at' => now()->addDay()]);
    $always = Book::factory()->create();

    expect($later->priceFor(BookFormat::Print))->toBe(450)
        ->and($always->priceFor(BookFormat::Print))->toBe(380)
        ->and($always->discountEndsAt(BookFormat::Print))->toBeNull();
});

test('a fixed coupon takes money off the books but not the delivery charge, and is recorded', function () {
    $book = Book::factory()->create(['discounted_price' => null]);
    Coupon::factory()->create(['code' => 'EID25', 'value' => 50]);

    $this->post("/books/{$book->slug}/order", couponOrder(['quantity' => 2, 'coupon_code' => ' eid25 ']))->assertRedirect();

    $order = Order::with('couponRedemption')->sole();

    expect($order->subtotal)->toBe(900)->and($order->discount_amount)->toBe(50)->and($order->total)->toBe(900 - 50 + 130)
        ->and($order->couponRedemption->code_snapshot)->toBe('EID25')
        ->and($order->payments->sole()->amount)->toBe($order->total);
});

test('a percent coupon respects its cap and never exceeds the books price', function () {
    $book = Book::factory()->create(['discounted_price' => null, 'regular_price' => 1000]);
    Coupon::factory()->percent(20, 100)->create(['code' => 'BIG']);

    $json = $this->postJson("/books/{$book->slug}/coupon", ['code' => 'big', 'format' => 'print', 'quantity' => 1])->assertOk()->json();

    expect($json['valid'])->toBeTrue()->and($json['discount'])->toBe(100);
});

test('each ticked condition is enforced', function () {
    $book = Book::factory()->create(['discounted_price' => null, 'regular_price' => 450]);
    $other = Book::factory()->create(['discounted_price' => null]);
    $check = fn (string $code, ?Book $for = null, string $phone = '01712345678') => $this->postJson('/books/'.($for ?? $book)->slug.'/coupon', ['code' => $code, 'format' => 'print', 'quantity' => 1, 'phone' => $phone])->json();

    Coupon::factory()->create(['code' => 'MIN', 'min_order_amount' => 1000]);
    Coupon::factory()->create(['code' => 'OFF', 'is_active' => false]);
    Coupon::factory()->create(['code' => 'OLD', 'ends_at' => now()->subDay()]);
    Coupon::factory()->create(['code' => 'SOON', 'starts_at' => now()->addDay()]);
    Coupon::factory()->create(['code' => 'ONLYONE', 'only_selected_books' => true])->books()->attach($book);

    expect($check('NOPE')['valid'])->toBeFalse()
        ->and($check('MIN')['message'])->toContain('১,০০০')
        ->and($check('OFF')['valid'])->toBeFalse()
        ->and($check('OLD')['valid'])->toBeFalse()
        ->and($check('SOON')['valid'])->toBeFalse()
        ->and($check('ONLYONE')['valid'])->toBeTrue()
        ->and($check('ONLYONE', $other)['valid'])->toBeFalse();
});

test('a coupon stops working after its total limit and its per-phone limit', function () {
    $book = Book::factory()->create(['discounted_price' => null]);
    Coupon::factory()->create(['code' => 'TWICE', 'max_uses' => 2, 'max_uses_per_phone' => 1]);

    $this->post("/books/{$book->slug}/order", couponOrder(['coupon_code' => 'TWICE']))->assertRedirect();
    $this->post("/books/{$book->slug}/order", couponOrder(['coupon_code' => 'TWICE']))->assertSessionHasErrors('coupon_code');

    $this->post("/books/{$book->slug}/order", couponOrder(['coupon_code' => 'TWICE', 'phone' => '01812345678', 'sender_number' => '01812345678']))->assertRedirect();
    $this->post("/books/{$book->slug}/order", couponOrder(['coupon_code' => 'TWICE', 'phone' => '01912345678', 'sender_number' => '01912345678']))->assertSessionHasErrors('coupon_code');

    expect(Order::count())->toBe(2);
});

test('a coupon can be set to skip books that are on a running discount', function () {
    $onSale = Book::factory()->create(['discounted_price' => 380]);
    Coupon::factory()->create(['code' => 'NOSALE', 'not_with_sale_price' => true]);
    Coupon::factory()->create(['code' => 'STACK']);

    $post = fn (string $code) => $this->postJson("/books/{$onSale->slug}/coupon", ['code' => $code, 'format' => 'print', 'quantity' => 1])->json('valid');

    expect($post('NOSALE'))->toBeFalse()->and($post('STACK'))->toBeTrue();
});

test('staff manage coupons with only the ticked conditions kept, and coupons are never listed publicly', function () {
    $marketing = User::factory()->withRole(Role::Marketing)->create();
    $book = Book::factory()->create();

    $this->actingAs($marketing)->post('/admin/coupons', [
        'code' => 'ad-fb', 'type' => 'percent', 'value' => 10, 'is_active' => '1',
        'use_cap' => '1', 'max_discount' => 100,
        'use_max_uses' => '1', 'max_uses' => 20,
        'min_order_amount' => 500, 'use_min_order' => '0',
    ])->assertRedirect('/admin/coupons');

    $coupon = Coupon::sole();

    expect($coupon->code)->toBe('AD-FB')->and($coupon->max_discount)->toBe(100)->and($coupon->max_uses)->toBe(20)
        ->and($coupon->min_order_amount)->toBeNull();

    $this->actingAs($marketing)->post('/admin/coupons', ['code' => 'X', 'type' => 'fixed', 'value' => 5])->assertSessionHasErrors('code');
    $this->actingAs($marketing)->post('/admin/coupons', ['code' => 'LIMITED', 'type' => 'fixed', 'value' => 5, 'use_max_uses' => '1'])->assertSessionHasErrors('max_uses');

    auth()->logout();
    $this->get("/books/{$book->slug}")->assertDontSee('AD-FB');
    $this->get("/books/{$book->slug}/order")->assertDontSee('AD-FB');
});

test('coupons and marketing settings are shared by role, not left to the admin alone', function () {
    $sales = User::factory()->withRole(Role::SalesExecutive)->create();
    $marketing = User::factory()->withRole(Role::Marketing)->create();
    $manager = User::factory()->withRole(Role::Manager)->create();

    $this->actingAs($sales)->get('/admin/coupons')->assertForbidden();
    $this->actingAs($sales)->get('/admin/settings/chat-button')->assertForbidden();
    $this->actingAs($manager)->get('/admin/coupons')->assertOk();
    $this->actingAs($manager)->get('/admin/settings/analytics')->assertForbidden();
    $this->actingAs($marketing)->get('/admin/coupons')->assertOk();
    $this->actingAs($marketing)->get('/admin/settings/chat-button')->assertOk();
    $this->actingAs($marketing)->get('/admin/settings/analytics')->assertOk();
    $this->actingAs($marketing)->get('/admin/settings/sales')->assertForbidden();
});

test('a used coupon is switched off instead of deleted', function () {
    $admin = User::factory()->withRole(Role::SuperAdmin)->create();
    $book = Book::factory()->create(['discounted_price' => null]);
    $coupon = Coupon::factory()->create(['code' => 'KEEP']);
    $this->post("/books/{$book->slug}/order", couponOrder(['coupon_code' => 'KEEP']))->assertRedirect();

    $this->actingAs($admin)->delete("/admin/coupons/{$coupon->id}")->assertRedirect();

    expect($coupon->fresh()->is_active)->toBeFalse();
});
