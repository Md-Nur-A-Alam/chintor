<?php

namespace App\Services;

use App\Enums\BookFormat;
use App\Models\Book;
use App\Models\Coupon;
use App\Support\Money;

/**
 * Decides whether a promo code applies to an order and how much it takes
 * off the books' price (never the delivery charge). The same check runs
 * for the live preview and again, under a row lock, when the order is placed.
 */
class CouponChecker
{
    public function check(string $code, Book $book, BookFormat $format, int $subtotal, ?string $phone, bool $lock = false): CouponResult
    {
        $query = Coupon::query()->where('code', Coupon::normalizeCode($code));
        $coupon = $lock ? $query->lockForUpdate()->first() : $query->first();

        if ($coupon === null || ! $coupon->is_active) {
            return new CouponResult(null, 0, __('site.coupon.invalid'));
        }

        $error = $this->problem($coupon, $book, $format, $subtotal, $phone);

        return $error === null
            ? new CouponResult($coupon, $this->discountFor($coupon, $subtotal))
            : new CouponResult($coupon, 0, $error);
    }

    private function problem(Coupon $coupon, Book $book, BookFormat $format, int $subtotal, ?string $phone): ?string
    {
        if ($coupon->starts_at?->isFuture()) {
            return __('site.coupon.not_started');
        }

        if ($coupon->ends_at?->isPast()) {
            return __('site.coupon.expired');
        }

        if ($coupon->max_uses !== null && $coupon->redemptions()->count() >= $coupon->max_uses) {
            return __('site.coupon.used_up');
        }

        if ($coupon->max_uses_per_phone !== null && $phone !== null
            && $coupon->redemptions()->where('phone', $phone)->count() >= $coupon->max_uses_per_phone) {
            return __('site.coupon.used_by_you');
        }

        if ($coupon->only_selected_books && ! $coupon->books()->whereKey($book->getKey())->exists()) {
            return __('site.coupon.wrong_book');
        }

        if ($coupon->not_with_sale_price && $book->discountIsRunning($format)) {
            return __('site.coupon.not_with_sale');
        }

        if ($coupon->min_order_amount !== null && $subtotal < $coupon->min_order_amount) {
            return __('site.coupon.min_order', ['amount' => Money::taka($coupon->min_order_amount)]);
        }

        return null;
    }

    private function discountFor(Coupon $coupon, int $subtotal): int
    {
        $discount = $coupon->type === Coupon::Percent
            ? (int) floor($subtotal * $coupon->value / 100)
            : $coupon->value;

        if ($coupon->type === Coupon::Percent && $coupon->max_discount !== null) {
            $discount = min($discount, $coupon->max_discount);
        }

        return max(0, min($discount, $subtotal));
    }
}
