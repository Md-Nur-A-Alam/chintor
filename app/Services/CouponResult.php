<?php

namespace App\Services;

use App\Models\Coupon;

/**
 * The outcome of checking a promo code against one order.
 */
final readonly class CouponResult
{
    public function __construct(
        public ?Coupon $coupon,
        public int $discount = 0,
        public ?string $error = null,
    ) {}

    public function isValid(): bool
    {
        return $this->coupon !== null && $this->error === null;
    }
}
