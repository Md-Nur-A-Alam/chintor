<?php

namespace App\Http\Controllers\Site;

use App\Enums\BookFormat;
use App\Http\Controllers\Controller;
use App\Http\Requests\Site\StoreOrderRequest;
use App\Models\Book;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\PaymentAccount;
use App\Models\User;
use App\Services\OrderPlacement;
use App\Support\Localization;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    /**
     * Checkout for one book in one format (?format=print|ebook); the first
     * format on sale is preselected.
     */
    public function create(Request $request, Book $book): View
    {
        $book->load(['authors', 'bundleItems']);
        $formats = $book->availableFormats();

        abort_unless($book->isPublished() && $formats !== [], 404);

        $format = BookFormat::tryFrom($request->string('format')->toString());

        return view('site.orders.create', [
            'book' => $book,
            'formats' => $formats,
            'format' => in_array($format, $formats, true) ? $format : $formats[0],
            'deliveryZones' => DeliveryZone::query()->active()->get(),
            'paymentAccounts' => PaymentAccount::query()->active()->get(),
        ]);
    }

    public function store(StoreOrderRequest $request, Book $book, OrderPlacement $orders): RedirectResponse
    {
        abort_unless($book->isPublished() && in_array($request->bookFormat(), $book->availableFormats(), true), 404);

        $order = $orders->place(
            $book,
            $request->integer('quantity') ?: 1,
            $request->safe()->except(['quantity', 'website', 'format']),
            $request,
            $request->bookFormat(),
        );

        $this->rememberDeliveryDetails($request);

        return redirect(Localization::route('orders.success', ['order' => $order->ulid]));
    }

    /**
     * A signed-in customer's first delivery address (and phone, for Google
     * accounts) is kept in the profile, so the next checkout is pre-filled.
     * Details already in the profile are never overwritten.
     */
    private function rememberDeliveryDetails(StoreOrderRequest $request): void
    {
        $customer = $request->user('customer');

        if ($customer === null) {
            return;
        }

        foreach (['phone' => 'phone', 'alt_phone' => 'alt_phone', 'district' => 'district', 'upazila' => 'upazila', 'address' => 'shipping_address'] as $profileField => $orderField) {
            if (blank($customer->{$profileField}) && filled($request->validated($orderField))) {
                $customer->{$profileField} = $request->validated($orderField);
            }
        }

        // The phone is unique across accounts; skip it if another account has it.
        if ($customer->isDirty('phone') && User::query()->where('phone', $customer->phone)->whereKeyNot($customer->getKey())->exists()) {
            $customer->phone = $customer->getOriginal('phone');
        }

        $customer->save();
    }

    public function success(Order $order): View
    {
        $order->load(['items.book.bundleItems', 'payments']);

        return view('site.orders.success', compact('order'));
    }

    /**
     * Order tracking without login: the order number plus the phone it was placed with.
     */
    public function track(Request $request): View
    {
        $reference = $request->string('reference')->trim()->upper()->toString();
        $phone = PhoneNumber::normalize($request->string('phone')->toString());
        $order = null;

        if ($reference !== '' && $phone !== null) {
            $order = Order::query()
                ->with(['items.book.bundleItems', 'payments'])
                ->where('reference', $reference)
                ->where('phone', $phone)
                ->first();
        }

        return view('site.orders.track', [
            'order' => $order,
            'searched' => $reference !== '',
            'reference' => $reference,
        ]);
    }
}
