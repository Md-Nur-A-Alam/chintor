<?php

use App\Enums\OrderStatus;
use App\Models\Book;
use App\Models\DeliveryZone;
use App\Models\ExamAttempt;
use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use App\Services\PaymentVerification;
use App\Services\SiteSettings;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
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

function enableGoogleLogin(): void
{
    app(SiteSettings::class)->updateGoogleLogin('123-abc.apps.googleusercontent.com', 'google-secret');
}

function fakeGoogleProfile(array $profile): void
{
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => 'token']),
        'openidconnect.googleapis.com/*' => Http::response([...['sub' => 'google-1', 'email' => 'new@gmail.com', 'email_verified' => true, 'name' => 'Karim Uddin'], ...$profile]),
    ]);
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

test('customers sign in with their phone or their email', function (string $login) {
    $user = customerAccount();

    $this->post('/login', ['login' => $login, 'password' => 'secret-pass'])->assertRedirect(route('account.dashboard'));

    $this->assertAuthenticatedAs($user, 'customer');
})->with(['01712345678', '+880 1712-345678', '০১৭১২৩৪৫৬৭৮', 'Rahim@Example.com']);

test('wrong passwords, staff accounts and switched-off accounts cannot sign in as customers', function (array $account, string $password) {
    customerAccount($account);

    $this->post('/login', ['login' => '01712345678', 'password' => $password])
        ->assertSessionHasErrors(['login' => __('account.login.failed')]);

    $this->assertGuest('customer');
})->with([
    'wrong password' => [[], 'wrong-pass'],
    'staff account' => [['type' => User::TypeStaff], 'secret-pass'],
    'switched off' => [['is_active' => false], 'secret-pass'],
]);

test('a customer session never opens the admin panel', function () {
    $this->actingAs(customerAccount(), 'customer')
        ->get('/admin')
        ->assertRedirect(route('admin.login'));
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
    $this->post("/books/{$book->slug}/order", accountOrderPayload(['format' => 'ebook']));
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

test('changing the password needs the current one', function () {
    $user = customerAccount();

    $this->actingAs($user, 'customer')->put('/account/password', ['current_password' => 'wrong', 'password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1'])
        ->assertSessionHasErrorsIn('password', 'current_password');

    $this->actingAs($user, 'customer')->put('/account/password', ['current_password' => 'secret-pass', 'password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1'])
        ->assertSessionHasNoErrors();

    $this->post('/account/logout');
    $this->post('/login', ['login' => '01712345678', 'password' => 'new-secret-1']);
    $this->assertAuthenticatedAs($user, 'customer');
});

test('a forgotten password is reset by an email link, for customer accounts only', function () {
    Notification::fake();
    $user = customerAccount();
    $staff = User::factory()->create(['email' => 'staff@example.com']);

    $this->post('/forgot-password', ['email' => 'staff@example.com'])->assertSessionHas('status', __('account.password_reset.link_sent'));
    Notification::assertNothingSentTo($staff);

    $this->post('/forgot-password', ['email' => 'RAHIM@example.com'])->assertSessionHas('status');

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
        $this->get(route('account.password.reset', ['token' => $notification->token, 'email' => $user->email]))->assertOk();

        $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'brand-new-pass',
            'password_confirmation' => 'brand-new-pass',
        ])->assertRedirect(route('account.login'));

        return true;
    });

    $this->post('/login', ['login' => 'rahim@example.com', 'password' => 'brand-new-pass']);
    $this->assertAuthenticatedAs($user, 'customer');
});

test('Google sign-in stays hidden until admin adds the client', function () {
    $this->get('/login')->assertDontSee(__('account.google.continue'));
    $this->get('/auth/google')->assertNotFound();

    enableGoogleLogin();

    $this->get('/login')->assertSee(__('account.google.continue'));
    $this->get('/auth/google')->assertRedirectContains('accounts.google.com');
});

test('Google creates a customer account and asks for the phone next', function () {
    enableGoogleLogin();
    fakeGoogleProfile([]);

    $this->get('/auth/google?locale=en');
    $state = session('google_sign_in.state');

    $this->get("/auth/google/callback?state={$state}&code=abc")->assertRedirect(route('en.account.profile.edit'));

    $user = User::sole();
    expect($user->isCustomer())->toBeTrue()
        ->and($user->google_id)->toBe('google-1')
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->password)->toBeNull();
    $this->assertAuthenticatedAs($user, 'customer');
});

test('Google never takes over an account that already uses the same email', function () {
    enableGoogleLogin();
    $existing = customerAccount(['email' => 'new@gmail.com']);
    fakeGoogleProfile([]);

    $this->get('/auth/google');
    $this->get('/auth/google/callback?state='.session('google_sign_in.state').'&code=abc')
        ->assertSessionHasErrors(['login' => __('account.google.email_in_use')]);

    expect($existing->fresh()->google_id)->toBeNull();
    $this->assertGuest('customer');
});

test('a Google callback with a forged state is refused', function () {
    enableGoogleLogin();
    fakeGoogleProfile([]);

    $this->get('/auth/google');
    $this->get('/auth/google/callback?state=forged&code=abc')->assertSessionHasErrors('login');

    Http::assertNothingSent();
    expect(User::count())->toBe(0);
});

test('a signed-in customer links Google from the profile and then signs in with it', function () {
    enableGoogleLogin();
    $user = customerAccount();
    fakeGoogleProfile(['sub' => 'google-77', 'email' => 'rahim@gmail.com']);

    $this->actingAs($user, 'customer')->get('/auth/google?connect=1');
    $this->get('/auth/google/callback?state='.session('google_sign_in.state').'&code=abc')->assertRedirect(route('account.profile.edit'));

    expect($user->fresh()->google_id)->toBe('google-77');

    $this->post('/account/logout');
    $this->get('/auth/google');
    $this->get('/auth/google/callback?state='.session('google_sign_in.state').'&code=abc');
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

test('admin can save the Google client without echoing the secret back', function () {
    $admin = User::factory()->withRole(Role::SuperAdmin)->create();

    $this->actingAs($admin)->put('/admin/settings/login', ['client_id' => '123-abc.apps.googleusercontent.com', 'client_secret' => 'super-secret-value'])
        ->assertSessionHasNoErrors();

    $this->actingAs($admin)->get('/admin/settings/login')
        ->assertOk()
        ->assertSee('••••alue')
        ->assertDontSee('super-secret-value')
        ->assertSee(route('account.google.callback'));
});
