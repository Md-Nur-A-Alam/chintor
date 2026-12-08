<?php

use App\Enums\BookFormat;
use App\Enums\OrderStatus;
use App\Models\Book;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use App\Services\PaymentVerification;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed([RoleSeeder::class, PermissionSeeder::class]);
    Storage::fake('local');
    Storage::disk('local')->put('ebooks/test/book.pdf', '%PDF-1.4 test');
    Storage::disk('local')->put('ebooks/test/reader.html', '<html><body>Reader edition</body></html>');
    DeliveryZone::factory()->create(['charge' => 130]);

    // E-books are bought and read only from a signed-in customer account.
    $this->actingAs(User::factory()->customer()->create(['phone' => '+8801712345678']), 'customer');
});

/**
 * @param  array<string, mixed>  $overrides
 */
function orderPayload(array $overrides = []): array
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

test('an e-book order needs no address and has no delivery charge', function () {
    $book = Book::factory()->withEbook()->create();

    $this->post("/books/{$book->slug}/order", orderPayload(['format' => 'ebook']))->assertRedirect();

    $order = Order::with('items')->sole();

    expect($order->items->sole()->format)->toBe(BookFormat::Ebook)
        ->and($order->total)->toBe(240)
        ->and($order->delivery_charge)->toBe(0)
        ->and($order->shipping_address)->toBeNull();
});

test('a printed copy still needs the address and adds the courier charge', function () {
    $book = Book::factory()->withEbook()->create();

    $this->post("/books/{$book->slug}/order", orderPayload(['format' => 'print']))->assertSessionHasErrors(['shipping_address', 'district']);

    $this->post("/books/{$book->slug}/order", orderPayload(['format' => 'print', 'quantity' => 2, 'shipping_address' => 'Road 1', 'district' => 'Dhaka']))->assertRedirect();

    expect(Order::sole()->total)->toBe(380 * 2 + 130);
});

test('an e-book opens only after the payment is verified, and only for its order', function () {
    $book = Book::factory()->withEbook()->create();
    $other = Book::factory()->withEbook()->create();
    $this->post("/books/{$book->slug}/order", orderPayload(['format' => 'ebook']));
    $order = Order::sole();

    $this->get("/orders/{$order->ulid}/ebooks/{$book->slug}")->assertNotFound();
    $this->get("/orders/{$order->ulid}")->assertSee(__('site.book.ebook_pending'));

    app(PaymentVerification::class)->verify($order->payments()->sole(), User::factory()->withRole(Role::Manager)->create());

    $this->get("/orders/{$order->ulid}/ebooks/{$book->slug}")->assertOk()->assertHeader('Cache-Control', 'max-age=0, no-store, private');
    $this->get("/orders/{$order->ulid}/ebooks/{$book->slug}/pdf")->assertOk()->assertDownload("{$book->slug}.pdf");
    $this->get("/orders/{$order->ulid}/ebooks/{$other->slug}")->assertNotFound();
    $this->get("/orders/{$order->ulid}")->assertSee(__('site.book.read_online'));
});

test('a printed order never unlocks the e-book', function () {
    $book = Book::factory()->withEbook()->create();
    $this->post("/books/{$book->slug}/order", orderPayload(['format' => 'print', 'quantity' => 1, 'shipping_address' => 'Road 1', 'district' => 'Dhaka']));
    $order = Order::sole();
    $order->update(['status' => OrderStatus::Confirmed]);

    $this->get("/orders/{$order->ulid}/ebooks/{$book->slug}")->assertNotFound();
});

test('a bundle sells at its own price, its e-book opens every volume and a printed set takes each volume from stock', function () {
    $volumes = Book::factory()->withEbook()->count(2)->sequence(['stock_quantity' => 5], ['stock_quantity' => 3])->create();
    $set = Book::factory()->bundle()->create(['sells_ebook' => true, 'regular_price' => 900, 'discounted_price' => 700, 'ebook_regular_price' => 500, 'ebook_discounted_price' => 300]);
    $set->bundleItems()->attach($volumes->pluck('id'));
    $manager = User::factory()->withRole(Role::Manager)->create();

    expect($set->fresh()->availableStock())->toBe(3)
        ->and($set->fresh()->availableFormats())->toBe([BookFormat::Print, BookFormat::Ebook]);

    $this->post("/books/{$set->slug}/order", orderPayload(['format' => 'ebook']));
    $ebookOrder = Order::sole();
    app(PaymentVerification::class)->verify($ebookOrder->payments()->sole(), $manager);

    foreach ($volumes as $volume) {
        $this->get("/orders/{$ebookOrder->ulid}/ebooks/{$volume->slug}")->assertOk();
    }

    $this->post("/books/{$set->slug}/order", orderPayload(['format' => 'print', 'quantity' => 2, 'shipping_address' => 'Road 1', 'district' => 'Dhaka']));
    $printOrder = Order::latest('id')->first();
    app(PaymentVerification::class)->verify($printOrder->payments()->sole(), $manager);

    expect($volumes->map(fn (Book $volume) => $volume->fresh()->stock_quantity)->all())->toBe([3, 1])
        ->and($printOrder->total)->toBe(700 * 2 + 130);
});

test('without files or a price, a book is not sold as an e-book', function () {
    $book = Book::factory()->create(['ebook_regular_price' => 200, 'ebook_pdf_path' => 'ebooks/missing.pdf']);

    expect($book->availableFormats())->toBe([BookFormat::Print]);
    $this->post("/books/{$book->slug}/order", orderPayload(['format' => 'ebook']))->assertNotFound();
});

test('staff upload e-book files to the private disk', function () {
    $admin = User::factory()->withRole(Role::SuperAdmin)->create();
    $book = Book::factory()->create();

    $this->actingAs($admin)->put("/admin/books/{$book->slug}", [
        'title' => ['bn' => 'বই'],
        'slug' => $book->slug,
        'regular_price' => 400,
        'stock_quantity' => 10,
        'status' => 'published',
        'sale_formats' => 'both',
        'ebook_regular_price' => 200,
        'ebook_pdf_file' => UploadedFile::fake()->create('book.pdf', 100, 'application/pdf'),
    ])->assertSessionHasNoErrors();

    $book->refresh();

    expect($book->ebook_pdf_path)->toBe("ebooks/{$book->id}/book.pdf")
        ->and(Storage::disk('local')->exists($book->ebook_pdf_path))->toBeTrue()
        ->and(file_exists(public_path($book->ebook_pdf_path)))->toBeFalse();
});

test('staff choose whether a book sells as a printed copy, an e-book or both', function (string $choice, array $formats) {
    $admin = User::factory()->withRole(Role::SuperAdmin)->create();
    $book = Book::factory()->withEbook()->create(['stock_quantity' => 5]);

    $this->actingAs($admin)->put("/admin/books/{$book->slug}", [
        'title' => ['bn' => 'বই'],
        'slug' => $book->slug,
        'regular_price' => 400,
        'stock_quantity' => 5,
        'ebook_regular_price' => 200,
        'status' => 'published',
        'sale_formats' => $choice,
    ])->assertSessionHasNoErrors();

    expect($book->fresh()->availableFormats())->toBe($formats);

    $this->post("/books/{$book->slug}/order", orderPayload(['format' => 'print', 'quantity' => 1, 'shipping_address' => 'Road 1', 'district' => 'Dhaka']))
        ->assertStatus(in_array(BookFormat::Print, $formats, true) ? 302 : 404);
    $this->post("/books/{$book->slug}/order", orderPayload(['format' => 'ebook']))
        ->assertStatus(in_array(BookFormat::Ebook, $formats, true) ? 302 : 404);
})->with([
    'printed only' => ['print', [BookFormat::Print]],
    'e-book only' => ['ebook', [BookFormat::Ebook]],
    'both' => ['both', [BookFormat::Print, BookFormat::Ebook]],
]);

test('an e-book-only book needs no printed price, and each chosen format needs its own price', function () {
    $admin = User::factory()->withRole(Role::SuperAdmin)->create();
    $book = Book::factory()->create();
    $form = ['title' => ['bn' => 'বই'], 'slug' => $book->slug, 'status' => 'published'];

    $this->actingAs($admin)->put("/admin/books/{$book->slug}", [...$form, 'sale_formats' => 'ebook'])
        ->assertSessionHasErrors('ebook_regular_price')
        ->assertSessionDoesntHaveErrors('regular_price');

    $this->actingAs($admin)->put("/admin/books/{$book->slug}", [...$form, 'sale_formats' => 'print'])
        ->assertSessionHasErrors('regular_price');
});
