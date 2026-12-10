<?php

namespace App\Services;

use App\Enums\BookFormat;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Book;
use App\Models\DeliveryZone;
use App\Models\Guardian;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Places a book order, as a guest or from a signed-in customer account
 * (the order then shows in the account). The customer pays by mobile
 * banking first and submits the transaction ID; staff verify it, then
 * printed books are couriered and e-books open (requirements §5.3, §27).
 *
 * An e-book order has no address, no delivery charge and one copy.
 */
class OrderPlacement
{
    public function __construct(private readonly StaffNotifier $notifier, private readonly CouponChecker $coupons) {}

    /**
     * @param  array{customer_name: string, phone: string, alt_phone?: ?string, shipping_address?: ?string, district?: ?string, upazila?: ?string, notes?: ?string, payment_method: string, sender_number?: ?string, transaction_id: string, coupon_code?: ?string}  $details
     */
    public function place(Book $book, int $quantity, array $details, Request $request, BookFormat $format = BookFormat::Print): Order
    {
        return DB::transaction(function () use ($book, $quantity, $details, $request, $format): Order {
            $ships = $format->needsShipping();
            $quantity = $ships ? $quantity : 1;
            $zone = $ships ? DeliveryZone::forDistrict($details['district']) : null;
            $unitPrice = $book->priceFor($format);
            $subtotal = $unitPrice * $quantity;
            $deliveryCharge = $zone?->charge ?? 0;

            $coupon = null;
            $discount = 0;

            if (filled($details['coupon_code'] ?? null)) {
                $result = $this->coupons->check($details['coupon_code'], $book, $format, $subtotal, $details['phone'], lock: true);

                if (! $result->isValid()) {
                    throw ValidationException::withMessages(['coupon_code' => $result->error]);
                }

                $coupon = $result->coupon;
                $discount = $result->discount;
            }

            $guardian = Guardian::updateOrCreate(['phone' => $details['phone']], ['name' => $details['customer_name']]);

            $order = Order::create([
                'guardian_id' => $guardian->id,
                'user_id' => $request->user('customer')?->getKey(),
                'customer_name' => $details['customer_name'],
                'phone' => $details['phone'],
                'alt_phone' => $details['alt_phone'] ?? null,
                'shipping_address' => $ships ? $details['shipping_address'] : null,
                'district' => $ships ? $details['district'] : null,
                'upazila' => $ships ? ($details['upazila'] ?? null) : null,
                'delivery_zone_id' => $zone?->id,
                'status' => OrderStatus::PendingVerification,
                'subtotal' => $subtotal,
                'delivery_charge' => $deliveryCharge,
                'discount_amount' => $discount,
                'total' => $subtotal - $discount + $deliveryCharge,
                'notes' => $details['notes'] ?? null,
                'locale' => app()->getLocale(),
                'ip_address' => $request->ip(),
            ]);

            $order->items()->create([
                'book_id' => $book->id,
                'format' => $format,
                'title_snapshot' => $book->translate('title', 'bn').($format === BookFormat::Ebook ? ' (ই-বুক)' : ''),
                'unit_price' => $unitPrice,
                'quantity' => $quantity,
                'line_total' => $subtotal,
            ]);

            $coupon?->redemptions()->create([
                'order_id' => $order->id,
                'phone' => $details['phone'],
                'code_snapshot' => $coupon->code,
                'discount_amount' => $discount,
            ]);

            $payment = $order->payments()->create([
                'method' => PaymentMethod::from($details['payment_method']),
                'amount' => $order->total,
                'sender_number' => $details['sender_number'] ?? null,
                'transaction_id' => $details['transaction_id'],
                'status' => PaymentStatus::Pending,
                'submitted_by' => 'customer',
            ]);

            $this->notifier->newOrder($order);
            $this->notifier->paymentSubmitted($payment);

            return $order;
        });
    }
}
