<?php

use App\Enums\OrderStatus;
use App\Models\Book;
use App\Models\DeliveryZone;
use App\Models\ExamAttempt;
use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use App\Services\CustomerDevices;
use App\Services\PaymentVerification;
use App\Support\Districts;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed([RoleSeeder::class, PermissionSeeder::class]);
    Storage::fake('local');
    Storage::disk('local')->put('ebooks/test/book.pdf', '%PDF-1.4 test');
    Storage::disk('local')->put('ebooks/test/reader.html', '<html><body>Reader edition</body></html>');
    DeliveryZone::factory()->create(['charge' => 130]);
});

function customerAccount(array $attributes = []): User
{
    return User::factory()->customer()->create([
        'phone' => '+8801712345678',
        'email' => 'rahim@example.com',
        'password' => 'secret-pass',
        ...$attributes,
    ]);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function accountOrderPayload(array $overrides = []): array
{
    return [
        'customer_name' => 'Rahim',
        'phone' => '01712345678',
        'payment_method' => 'bkash',
        'sender_number' => '01712345678',
        'transaction_id' => 'TRX'.fake()->unique()->numberBetween(1000, 99999),
        ...$overrides,
    ];
}

test('signing up needs only name, phone and password, and signs the customer in', function () {
    $this->post('/register', ['name' => 'Rahim Uddin', 'phone' => '01812-345678', 'password' => 'secret-pass'])
        ->assertRedirect(route('account.dashboard'));

    $user = User::sole();

    expect($user->isCustomer())->toBeTrue()
        ->and($user->phone)->toBe('+8801812345678')
        ->and($user->profileCompletion())->toBeLessThan(100);
    $this->assertAuthenticatedAs($user, 'customer');
    $this->assertGuest('web');
});

test('a phone number can hold only one account', function () {
    customerAccount();

    $this->post('/register', ['name' => 'Someone', 'phone' => '01712345678', 'password' => 'secret-pass'])
        ->assertSessionHasErrors(['phone' => __('account.register.phone_taken')]);
});

test('customers sign in with their phone number in any common format', function (string $phone) {
    $user = customerAccount();

    $this->post('/login', ['phone' => $phone, 'password' => 'secret-pass'])->assertRedirect(route('account.dashboard'));

    $this->assertAuthenticatedAs($user, 'customer');
})->with(['01712345678', '+880 1712-345678', '০১৭১২৩৪৫৬৭৮']);

test('an email address is never accepted for signing in', function () {
    customerAccount();

    $this->post('/login', ['phone' => 'rahim@example.com', 'password' => 'secret-pass'])->assertSessionHasErrors('phone');
    $this->post('/login', ['login' => 'rahim@example.com', 'password' => 'secret-pass'])->assertSessionHasErrors('phone');

    $this->assertGuest('customer');
});

test('forgotten passwords are handled by phone, not email', function () {
    $this->get('/forgot-password')->assertOk()->assertSee(__('account.password_reset.subtitle'));
    // Only a phone number is accepted; an email address is not a way to reset anything.
    $this->post('/forgot-password', ['email' => 'rahim@example.com'])->assertSessionHasErrors('phone');
});

test('wrong passwords and switched-off accounts cannot sign in', function (array $account, string $password) {
    customerAccount($account);

    $this->post('/login', ['phone' => '01712345678', 'password' => $password])
        ->assertSessionHasErrors(['phone' => __('account.login.failed')]);

    $this->assertGuest('customer');
})->with([
    'wrong password' => [[], 'wrong-pass'],
    'switched off' => [['is_active' => false], 'secret-pass'],
]);

test('a customer session never opens the admin panel', function () {
    $this->actingAs(customerAccount(), 'customer')
        ->get('/admin')
        ->assertRedirect(route('account.login'));
});

test('guests are sent to the login page of their language', function () {
    $this->get('/account')->assertRedirect(route('account.login'));
    $this->get('/en/account/orders')->assertRedirect(route('en.account.login'));
});

test('signed-in customers skip the login page and can log out', function () {
    $user = customerAccount();

    $this->actingAs($user, 'customer')->get('/login')->assertRedirect(route('account.dashboard'));
    $this->actingAs($user, 'customer')->post('/account/logout')->assertRedirect(route('home'));

    $this->assertGuest('customer');
});

test('a customer switched off mid-session is signed out', function () {
    $user = customerAccount();
    $this->actingAs($user, 'customer')->get('/account')->assertOk();

    $user->update(['is_active' => false]);

    $this->actingAs($user, 'customer')->get('/account')->assertRedirect(route('account.login'));
    $this->assertGuest('customer');
});

test('every account page renders', function (string $url) {
    $user = customerAccount();
    $book = Book::factory()->withEbook()->create();
    $this->actingAs($user, 'customer')->post("/books/{$book->slug}/order", accountOrderPayload(['format' => 'ebook']));
    $order = Order::sole();

    $this->actingAs($user, 'customer')->get(str_replace('{order}', $order->reference, $url))->assertOk();
})->with(['/account', '/account/orders', '/account/orders/{order}', '/account/library', '/account/exams', '/account/profile', '/en/account', '/en/account/profile']);

test('an order placed while signed in belongs to the account and fills in the profile', function () {
    $user = customerAccount();
    $book = Book::factory()->withEbook()->create();

    $this->actingAs($user, 'customer')->get("/books/{$book->slug}/order?format=print")->assertSee('value="'.e($user->name).'"', false);

    $this->actingAs($user, 'customer')->post("/books/{$book->slug}/order", accountOrderPayload([
        'format' => 'print', 'quantity' => 1, 'shipping_address' => 'Road 1, House 2', 'district' => 'Dhaka',
    ]))->assertRedirect();

    $order = Order::sole();

    expect($order->user_id)->toBe($user->id)
        ->and($user->fresh()->address)->toBe('Road 1, House 2')
        ->and($user->fresh()->district)->toBe('Dhaka');

    $this->actingAs($user, 'customer')->get('/account/orders')->assertSee($order->reference);
    $this->actingAs($user, 'customer')->get("/account/orders/{$order->reference}")->assertSee($order->reference);
});

test('a customer cannot open another account\'s order', function () {
    $owner = customerAccount();
    $book = Book::factory()->withEbook()->create();
    $this->actingAs($owner, 'customer')->post("/books/{$book->slug}/order", accountOrderPayload(['format' => 'ebook']));

    $stranger = customerAccount(['phone' => '+8801912345678', 'email' => 'other@example.com']);

    $this->actingAs($stranger, 'customer')->get('/account/orders/'.Order::sole()->reference)->assertNotFound();
});

test('a guest order is added to the account with its order number and phone', function () {
    $book = Book::factory()->withEbook()->create();
    $this->post("/books/{$book->slug}/order", accountOrderPayload(['format' => 'print', 'quantity' => 1, 'shipping_address' => 'Road 1', 'district' => 'Dhaka']));
    $order = Order::sole();
    $user = customerAccount(['phone' => '+8801912345678']);

    $this->actingAs($user, 'customer')->post('/account/orders/claim', ['reference' => $order->reference, 'phone' => '01799999999'])
        ->assertSessionHasErrors('reference');
    expect($order->fresh()->user_id)->toBeNull();

    $this->actingAs($user, 'customer')->post('/account/orders/claim', ['reference' => strtolower($order->reference), 'phone' => '01712345678'])
        ->assertSessionHasNoErrors();
    expect($order->fresh()->user_id)->toBe($user->id);

    // Once in an account, nobody else can take it.
    $other = customerAccount(['phone' => '+8801612345678', 'email' => 'x@example.com']);
    $this->actingAs($other, 'customer')->post('/account/orders/claim', ['reference' => $order->reference, 'phone' => '01712345678'])
        ->assertSessionHasErrors('reference');
    expect($order->fresh()->user_id)->toBe($user->id);
});

test('the e-book library shows a bought e-book once the payment is verified', function () {
    $user = customerAccount();
    $book = Book::factory()->withEbook()->create();
    $this->actingAs($user, 'customer')->post("/books/{$book->slug}/order", accountOrderPayload(['format' => 'ebook']));
    $order = Order::sole();

    $this->actingAs($user, 'customer')->get('/account/library')
        ->assertSee(__('account.library.pending_title'))
        ->assertDontSee(route('ebooks.read', ['order' => $order->ulid, 'book' => $book]), false);

    app(PaymentVerification::class)->verify($order->payments()->sole(), User::factory()->withRole(Role::Manager)->create());

    expect($order->fresh()->status)->not->toBe(OrderStatus::PendingVerification);
    $this->actingAs($user, 'customer')->get('/account/library')
        ->assertSee(__('site.book.read_online'))
        ->assertSee(route('ebooks.read', ['order' => $order->ulid, 'book' => $book]), false);
});

test('the profile can be completed, and phone and email stay unique', function () {
    $user = customerAccount(['email' => null]);
    customerAccount(['phone' => '+8801912345678', 'email' => 'taken@example.com']);

    $this->actingAs($user, 'customer')->put('/account/profile', ['name' => 'Rahim', 'phone' => '01712345678', 'email' => 'taken@example.com'])
        ->assertSessionHasErrors(['email' => __('account.profile.email_taken')]);

    $this->actingAs($user, 'customer')->put('/account/profile', [
        'name' => 'Rahim Uddin', 'phone' => '01712345678', 'email' => 'Rahim@Mail.com', 'date_of_birth' => '2014-05-01',
        'class_level' => 5, 'school_name' => 'Ideal School', 'district' => 'Dhaka', 'upazila' => 'Mirpur', 'address' => 'Road 1',
    ])->assertSessionHasNoErrors();

    expect($user->fresh())
        ->email->toBe('rahim@mail.com')
        ->class_level->toBe(5)
        ->and($user->fresh()->profileCompletion())->toBe(100);
});

test('the sign-in phone cannot be changed from the profile', function () {
    $user = customerAccount();

    $this->actingAs($user, 'customer')->put('/account/profile', ['name' => 'Rahim', 'phone' => '01999999999'])->assertSessionHasNoErrors();

    expect($user->fresh()->phone)->toBe('+8801712345678');
});

test('changing the password needs the current one', function () {
    $user = customerAccount();

    $this->actingAs($user, 'customer')->put('/account/password', ['current_password' => 'wrong', 'password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1'])
        ->assertSessionHasErrorsIn('password', 'current_password');

    $this->actingAs($user, 'customer')->put('/account/password', ['current_password' => 'secret-pass', 'password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1'])
        ->assertSessionHasNoErrors();

    $this->post('/account/logout');
    $this->post('/login', ['phone' => '01712345678', 'password' => 'new-secret-1']);
    $this->assertAuthenticatedAs($user, 'customer');
});

test('Arena sittings taken while signed in show in the account', function () {
    $user = customerAccount();
    $attempt = ExamAttempt::factory()->create(['user_id' => $user->id, 'submitted_at' => now(), 'correct_count' => 1]);

    $this->actingAs($user, 'customer')->get('/account/exams')->assertSee(route('arena.attempts.result', ['attempt' => $attempt]), false);
});

test('staff screens list only staff, and customers are managed from their own page', function () {
    $admin = User::factory()->withRole(Role::SuperAdmin)->create();
    $customer = customerAccount(['name' => 'Customer Rahim']);

    $this->actingAs($admin)->get('/admin/users')->assertDontSee('Customer Rahim');
    $this->actingAs($admin)->get("/admin/users/{$customer->id}/edit")->assertNotFound();
    $this->actingAs($admin)->get('/admin/customers')->assertOk()->assertSee('Customer Rahim');

    $this->actingAs($admin)->put("/admin/customers/{$customer->id}", ['is_active' => 0])->assertRedirect();
    expect($customer->fresh()->is_active)->toBeFalse();
});

test('orders placed as a guest with the same phone join the account on sign up and on sign in', function () {
    $book = Book::factory()->withEbook()->create();
    $printOrder = fn (string $phone = '01712345678'): array => accountOrderPayload([
        'format' => 'print', 'quantity' => 1, 'shipping_address' => 'Road 1', 'district' => 'Dhaka', 'phone' => $phone,
    ]);

    $this->post("/books/{$book->slug}/order", $printOrder());
    $this->post('/register', ['name' => 'Rahim', 'phone' => '01712345678', 'password' => 'secret-pass'])
        ->assertSessionHas('linked_orders', 1);
    $user = User::where('type', User::TypeCustomer)->sole();
    expect(Order::sole()->user_id)->toBe($user->id);

    $this->post('/account/logout');
    $this->post("/books/{$book->slug}/order", $printOrder());
    $this->post("/books/{$book->slug}/order", $printOrder('01912345678'));

    $this->post('/login', ['phone' => '01712345678', 'password' => 'secret-pass'])->assertSessionHas('linked_orders', 1);

    expect($user->orders()->count())->toBe(2)
        ->and(Order::whereNull('user_id')->count())->toBe(1);
});

test('buying an e-book needs a signed-in account', function () {
    $book = Book::factory()->withEbook()->create();

    $this->get("/books/{$book->slug}/order?format=ebook")->assertRedirect(route('account.login'));
    $this->post("/books/{$book->slug}/order", accountOrderPayload(['format' => 'ebook']))->assertRedirect(route('account.login'));

    expect(Order::count())->toBe(0);
});

test('a bought e-book opens only for the account that bought it', function () {
    $owner = customerAccount();
    $book = Book::factory()->withEbook()->create();
    $this->actingAs($owner, 'customer')->post("/books/{$book->slug}/order", accountOrderPayload(['format' => 'ebook']));
    $order = Order::sole();
    app(PaymentVerification::class)->verify($order->payments()->sole(), User::factory()->withRole(Role::Manager)->create());
    $reader = route('ebooks.read', ['order' => $order->ulid, 'book' => $book]);

    $this->actingAs($owner, 'customer')->get($reader)->assertOk();

    $stranger = customerAccount(['phone' => '+8801912345678', 'email' => 'other@example.com']);
    $this->actingAs($stranger, 'customer')->get($reader)->assertNotFound();

    auth('customer')->logout();
    $this->get($reader)->assertRedirect(route('account.login'));
});

test('an account works on three devices, and a fourth locks it everywhere until staff unlock it', function () {
    $user = customerAccount();
    $login = ['phone' => '01712345678', 'password' => 'secret-pass'];

    foreach (range(1, 3) as $device) {
        $this->withCookie(CustomerDevices::COOKIE, "device-{$device}")->post('/login', $login)->assertRedirect(route('account.dashboard'));
        $this->post('/account/logout');
    }

    // The same browser signing in again is not a new device.
    $this->withCookie(CustomerDevices::COOKIE, 'device-1')->post('/login', $login)->assertRedirect(route('account.dashboard'));
    expect($user->devices()->count())->toBe(3);
    $this->post('/account/logout');

    $this->withCookie(CustomerDevices::COOKIE, 'device-4')->post('/login', $login)->assertSessionHasErrors('phone');
    $this->assertGuest('customer');
    expect($user->fresh()->devices_locked_at)->not->toBeNull();

    // Already signed-in devices are thrown out too, and even a known device cannot get back in.
    $this->actingAs($user->fresh(), 'customer')->get('/account')->assertRedirect(route('account.login'));
    $this->assertGuest('customer');
    $this->withCookie(CustomerDevices::COOKIE, 'device-1')->post('/login', $login)->assertSessionHasErrors('phone');

    $admin = User::factory()->withRole(Role::SuperAdmin)->create();
    $this->actingAs($admin)->delete("/admin/customers/{$user->id}/devices")->assertRedirect();

    expect($user->fresh()->devices_locked_at)->toBeNull()
        ->and($user->devices()->count())->toBe(0);
    $this->withCookie(CustomerDevices::COOKIE, 'device-4')->post('/login', $login)->assertRedirect(route('account.dashboard'));
});

test('staff give a customer who forgot the password a temporary one', function () {
    $user = customerAccount();
    $admin = User::factory()->withRole(Role::SuperAdmin)->create();

    $this->actingAs($admin)->post("/admin/customers/{$user->id}/password")->assertSessionHas('status');
    $temporary = str(session('status'))->match('/\d{8}/')->toString();

    expect($temporary)->not->toBe('');
    $this->post('/login', ['phone' => '01712345678', 'password' => 'secret-pass'])->assertSessionHasErrors('phone');
    $this->post('/login', ['phone' => '01712345678', 'password' => $temporary])->assertRedirect(route('account.dashboard'));
});

test('staff sign in from the same login page and land in the admin panel', function () {
    $staff = User::factory()->withRole(Role::Manager)->create(['phone' => '+8801512345678', 'password' => 'staff-pass']);

    $this->post('/login', ['phone' => '01512345678', 'password' => 'staff-pass'])->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($staff, 'web');
    $this->assertGuest('customer');
    expect($staff->devices()->count())->toBe(0);
});

test('a guest order invites the buyer to open an account with the same phone', function () {
    $book = Book::factory()->create();
    $this->post("/books/{$book->slug}/order", accountOrderPayload(['format' => 'print', 'quantity' => 1, 'shipping_address' => 'Road 1', 'district' => 'Dhaka']));
    $order = Order::sole();
    $register = route('account.register', ['phone' => '01712345678']);

    $this->get("/orders/{$order->ulid}")->assertSee(__('site.track.register_cta'))->assertSee($register, false);
    $this->get("/track-order?reference={$order->reference}&phone=01712345678")->assertSee(__('site.track.register_cta'));
    $this->get($register)->assertSee('value="01712345678"', false);

    customerAccount();
    $this->get("/orders/{$order->ulid}")->assertSee(__('site.track.login_cta'))->assertDontSee(__('site.track.register_cta'));
});

test('orders can be tracked from the homepage and the books page', function () {
    $this->get('/')->assertSee(__('site.home.sections.track_order.title'))->assertSee(route('orders.track'), false);
    $this->get('/books')->assertSee(__('site.track.card_title'))->assertSee(route('orders.track'), false);
});

test('the address picker offers every district with its upazilas, and the upazila may be typed freely', function () {
    $districts = collect(Districts::forPicker())->keyBy('key');

    expect($districts)->toHaveCount(64)
        ->and($districts->every(fn (array $district): bool => $district['upazilas'] !== []))->toBeTrue()
        ->and($districts['Chattogram']['aliases'])->toContain('Chittagong')
        ->and(collect($districts['Dhaka']['upazilas'])->pluck(0))->toContain('Savar', 'Mirpur');

    $user = customerAccount();
    $this->actingAs($user, 'customer')->get('/account/profile')->assertSee('locationPicker', false);
    $this->actingAs($user, 'customer')->put('/account/profile', ['name' => 'Rahim', 'phone' => '01712345678', 'district' => 'Dhaka', 'upazila' => 'নতুন এলাকা'])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->upazila)->toBe('নতুন এলাকা');
});
