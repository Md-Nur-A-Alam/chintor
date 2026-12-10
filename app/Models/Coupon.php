<?php

namespace App\Models;

use Database\Factories\CouponFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A promo code staff hand out through ads or referrals; it is never listed
 * on the website. Each condition is optional: a null column means the
 * condition is not applied.
 */
class Coupon extends Model
{
    /** @use HasFactory<CouponFactory> */
    use HasFactory;

    public const Fixed = 'fixed';

    public const Percent = 'percent';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code', 'note', 'type', 'value', 'max_discount', 'min_order_amount', 'starts_at', 'ends_at',
        'max_uses', 'max_uses_per_phone', 'only_selected_books', 'not_with_sale_price', 'is_active',
    ];

    public static function normalizeCode(string $code): string
    {
        return strtoupper(preg_replace('/\s+/', '', trim($code)) ?? '');
    }

    /**
     * @return BelongsToMany<Book, $this>
     */
    public function books(): BelongsToMany
    {
        return $this->belongsToMany(Book::class, 'book_coupon');
    }

    /**
     * @return HasMany<CouponRedemption, $this>
     */
    public function redemptions(): HasMany
    {
        return $this->hasMany(CouponRedemption::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'integer',
            'max_discount' => 'integer',
            'min_order_amount' => 'integer',
            'max_uses' => 'integer',
            'max_uses_per_phone' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'only_selected_books' => 'boolean',
            'not_with_sale_price' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
