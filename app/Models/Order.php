<?php

namespace App\Models;

use App\Enums\BookFormat;
use App\Enums\OrderStatus;
use App\Models\Concerns\HasReference;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

/**
 * A book order, placed as a guest or from a customer account; printed
 * copies are delivered by courier, e-books open online.
 */
class Order extends Model
{
    use HasReference, SoftDeletes;

    protected const REFERENCE_CODE = 'O';

    /**
     * Couriers commonly used in Bangladesh.
     *
     * @var array<string, string>
     */
    public const COURIERS = [
        'steadfast' => 'Steadfast',
        'pathao' => 'Pathao',
        'redx' => 'RedX',
        'sundarban' => 'সুন্দরবন কুরিয়ার',
        'sa_paribahan' => 'এস এ পরিবহন',
        'other' => 'অন্যান্য',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'guardian_id',
        'user_id',
        'lead_id',
        'customer_name',
        'phone',
        'alt_phone',
        'shipping_address',
        'district',
        'upazila',
        'delivery_zone_id',
        'status',
        'subtotal',
        'discount_amount',
        'delivery_charge',
        'total',
        'courier',
        'tracking_code',
        'shipped_at',
        'delivered_at',
        'notes',
        'staff_notes',
        'locale',
        'ip_address',
    ];

    /**
     * @return HasOne<CouponRedemption, $this>
     */
    public function couponRedemption(): HasOne
    {
        return $this->hasOne(CouponRedemption::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return BelongsTo<DeliveryZone, $this>
     */
    public function deliveryZone(): BelongsTo
    {
        return $this->belongsTo(DeliveryZone::class);
    }

    /**
     * The customer account that placed (or later claimed) the order.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Guardian, $this>
     */
    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }

    /**
     * @return MorphMany<Payment, $this>
     */
    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable')->latest();
    }

    public function needsShipping(): bool
    {
        return $this->items->contains(fn (OrderItem $item): bool => $item->format->needsShipping());
    }

    /**
     * E-books open once the payment is verified, and stay open unless the
     * order is cancelled or returned.
     */
    public function ebooksAreUnlocked(): bool
    {
        return ! in_array($this->status, [OrderStatus::PendingVerification, OrderStatus::Cancelled, OrderStatus::Returned], true);
    }

    /**
     * Every book whose e-book this order bought (bundles opened into volumes).
     *
     * @return Collection<int, Book>
     */
    public function ebookBooks(): Collection
    {
        return $this->items
            ->filter(fn (OrderItem $item): bool => $item->format === BookFormat::Ebook && $item->book !== null)
            ->flatMap(fn (OrderItem $item) => $item->book->ebookVolumes())
            ->unique('id')
            ->values();
    }

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'subtotal' => 'integer',
            'delivery_charge' => 'integer',
            'total' => 'integer',
        ];
    }
}
