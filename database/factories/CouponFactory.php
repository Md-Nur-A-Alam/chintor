<?php

namespace Database\Factories;

use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('PROMO####')),
            'type' => Coupon::Fixed,
            'value' => 50,
            'is_active' => true,
        ];
    }

    public function percent(int $value, ?int $cap = null): static
    {
        return $this->state(['type' => Coupon::Percent, 'value' => $value, 'max_discount' => $cap]);
    }
}
