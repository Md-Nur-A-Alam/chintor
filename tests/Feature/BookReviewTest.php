<?php

use App\Enums\OrderStatus;
use App\Models\Book;
use App\Models\BookReview;
use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->book = Book::factory()->create();
    $this->customer = User::factory()->customer()->create();
});

function boughtBy(User $user, Book $book, OrderStatus $status = OrderStatus::Delivered): void
{
    $order = Order::forceCreate([
        'ulid' => (string) Str::ulid(), 'reference' => 'CH-'.Str::random(8), 'user_id' => $user->id, 'customer_name' => $user->name, 'phone' => '01712345678',
        'shipping_address' => 'ঢাকা', 'district' => 'ঢাকা', 'status' => $status, 'subtotal' => 400, 'total' => 400,
    ]);
    $order->items()->forceCreate(['order_id' => $order->id, 'book_id' => $book->id, 'format' => 'print', 'title_snapshot' => 'x', 'unit_price' => 400, 'quantity' => 1, 'line_total' => 400]);
}

test('guests cannot post a review and are pointed to log in', function () {
    $this->post("/books/{$this->book->slug}/reviews", ['rating' => 5, 'body' => 'চমৎকার বই'])->assertRedirect();

    expect(BookReview::count())->toBe(0);
    $this->get("/books/{$this->book->slug}")->assertOk()->assertSee(route('account.login'), false);
});

test('a customer reviews with stars, opinion and a photo, and can edit it', function () {
    Storage::fake('uploads');

    $this->actingAs($this->customer, 'customer')->post("/books/{$this->book->slug}/reviews", [
        'rating' => 4, 'body' => 'বইটা দারুণ লেগেছে', 'image' => UploadedFile::fake()->create('me.jpg', 50, 'image/jpeg'),
    ])->assertSessionHasNoErrors()->assertRedirect();

    $review = BookReview::sole();
    expect($review->rating)->toBe(4)->and($review->image_url)->not->toBeNull()->and($review->is_verified_purchase)->toBeFalse();

    $this->actingAs($this->customer, 'customer')->post("/books/{$this->book->slug}/reviews", ['rating' => 5, 'body' => 'আরও ভালো লাগলো'])->assertSessionHasNoErrors();

    expect(BookReview::count())->toBe(1)->and(BookReview::sole()->rating)->toBe(5)->and(BookReview::sole()->image_url)->toBe($review->image_url);
    $this->get("/books/{$this->book->slug}")->assertSee('আরও ভালো লাগলো');
});

test('a review from a customer with a live order is marked as a verified buyer, a cancelled order does not count', function () {
    boughtBy($this->customer, $this->book);
    $other = User::factory()->customer()->create();
    boughtBy($other, $this->book, OrderStatus::Cancelled);

    foreach ([$this->customer, $other] as $user) {
        $this->actingAs($user, 'customer')->post("/books/{$this->book->slug}/reviews", ['rating' => 5, 'body' => 'চমৎকার বই'])->assertSessionHasNoErrors();
    }

    expect(BookReview::where('user_id', $this->customer->id)->first()->is_verified_purchase)->toBeTrue()
        ->and(BookReview::where('user_id', $other->id)->first()->is_verified_purchase)->toBeFalse();
});

test('invalid ratings and empty opinions are rejected', function () {
    $this->actingAs($this->customer, 'customer')->post("/books/{$this->book->slug}/reviews", ['rating' => 6, 'body' => 'ok'])->assertSessionHasErrors(['rating', 'body']);
});

test('hidden reviews are not shown and featured ones come first', function () {
    BookReview::factory()->for($this->book)->create(['body' => 'সাধারণ মন্তব্য']);
    BookReview::factory()->for($this->book)->create(['body' => 'লুকানো মন্তব্য', 'is_hidden' => true]);
    BookReview::factory()->for($this->book)->create(['body' => 'সেরা মন্তব্য', 'is_featured' => true]);

    $this->get("/books/{$this->book->slug}")->assertOk()->assertDontSee('লুকানো মন্তব্য')->assertSeeInOrder(['সেরা মন্তব্য', 'সাধারণ মন্তব্য']);
});

test('staff can feature, hide and delete reviews', function () {
    $this->seed([RoleSeeder::class, PermissionSeeder::class]);
    $admin = User::factory()->withRole(Role::SuperAdmin)->create();
    $review = BookReview::factory()->for($this->book)->create();

    $this->actingAs($admin)->get('/admin/book-reviews')->assertOk()->assertSee($review->body);

    $this->actingAs($admin)->put("/admin/book-reviews/{$review->id}", ['action' => 'feature'])->assertRedirect();
    expect($review->fresh()->is_featured)->toBeTrue();

    $this->actingAs($admin)->put("/admin/book-reviews/{$review->id}", ['action' => 'hide']);
    expect($review->fresh()->is_hidden)->toBeTrue()->and($review->fresh()->is_featured)->toBeFalse();

    $this->actingAs($admin)->delete("/admin/book-reviews/{$review->id}");
    expect(BookReview::count())->toBe(0);

    $this->actingAs($this->customer)->get('/admin/book-reviews')->assertRedirect();
});

test('staff reply shows under the review and can be removed', function () {
    $this->seed([RoleSeeder::class, PermissionSeeder::class]);
    $admin = User::factory()->withRole(Role::SuperAdmin)->create();
    $review = BookReview::factory()->for($this->book)->create();

    $this->actingAs($admin)->put("/admin/book-reviews/{$review->id}/reply", ['staff_reply' => 'ধন্যবাদ আপনাকে!'])->assertSessionHasNoErrors();
    $this->get("/books/{$this->book->slug}")->assertSee('ধন্যবাদ আপনাকে!');

    $this->actingAs($admin)->put("/admin/book-reviews/{$review->id}/reply", ['staff_reply' => '  ']);
    expect($review->fresh()->staff_reply)->toBeNull()->and($review->fresh()->replied_at)->toBeNull();
});

test('a customer can set a profile picture and reviews show it, or the first letter when there is none', function () {
    Storage::fake('uploads');

    $this->customer->update(['name' => 'রহিম উদ্দিন']);
    BookReview::factory()->for($this->book)->for($this->customer)->create();

    $this->get("/books/{$this->book->slug}")->assertSee('>র</span>', false);

    $this->actingAs($this->customer, 'customer')->put('/account/profile', [
        'name' => 'রহিম উদ্দিন', 'phone' => $this->customer->phone, 'avatar' => UploadedFile::fake()->create('me.png', 30, 'image/png'),
    ])->assertSessionHasNoErrors();

    $url = $this->customer->fresh()->avatar_url;
    expect($url)->not->toBeNull();
    $this->get("/books/{$this->book->slug}")->assertSee($url, false);

    $this->actingAs($this->customer, 'customer')->put('/account/profile', [
        'name' => 'রহিম উদ্দিন', 'phone' => $this->customer->phone, 'remove_avatar' => '1',
    ])->assertSessionHasNoErrors();
    expect($this->customer->fresh()->avatar_url)->toBeNull();
});
