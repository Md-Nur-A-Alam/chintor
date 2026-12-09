<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    public const TypeStaff = 'staff';

    public const TypeCustomer = 'customer';

    /**
     * Profile fields a customer fills in after signing up; the account
     * page shows how many are done.
     *
     * @var list<string>
     */
    public const PROFILE_FIELDS = ['phone', 'email', 'date_of_birth', 'class_level', 'school_name', 'district', 'address'];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'phone',
        'alt_phone',
        'avatar_url',
        'email',
        'password',
        'type',
        'office_id',
        'designation',
        'joined_on',
        'date_of_birth',
        'class_level',
        'school_name',
        'district',
        'upazila',
        'address',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * @return HasMany<ExamAttempt, $this>
     */
    public function examAttempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    /**
     * Every e-book this customer owns, each with the order that unlocked it
     * (its private reading link). Orders still awaiting payment checks are
     * left out; e-books open once staff verify the payment.
     *
     * @return Collection<int, array{book: Book, order: Order}>
     */
    public function ebookLibrary(): Collection
    {
        return $this->orders()
            ->with('items.book.bundleItems')
            ->oldest()
            ->get()
            ->filter(fn (Order $order): bool => $order->ebooksAreUnlocked())
            ->flatMap(fn (Order $order) => $order->ebookBooks()->map(fn (Book $book): array => ['book' => $book, 'order' => $order]))
            ->unique(fn (array $entry): int => $entry['book']->id)
            ->values();
    }

    /**
     * @return HasMany<CustomerDevice, $this>
     */
    public function devices(): HasMany
    {
        return $this->hasMany(CustomerDevice::class);
    }

    /**
     * Bring orders and Exam Arena sittings made without signing in, with
     * this account's phone number, into the account. Ones already in
     * another account are left alone. Returns how many orders moved in.
     */
    public function linkGuestActivityByPhone(): int
    {
        if (blank($this->phone) || ! $this->isCustomer()) {
            return 0;
        }

        ExamAttempt::query()->whereNull('user_id')->where('phone', $this->phone)->update(['user_id' => $this->getKey()]);

        return Order::query()->whereNull('user_id')->where('phone', $this->phone)->update(['user_id' => $this->getKey()]);
    }

    public function isCustomer(): bool
    {
        return $this->type === self::TypeCustomer;
    }

    /**
     * How much of the customer profile is filled in, 0–100.
     */
    public function profileCompletion(): int
    {
        $filled = collect(self::PROFILE_FIELDS)->filter(fn (string $field): bool => filled($this->{$field}))->count();

        return (int) round($filled / count(self::PROFILE_FIELDS) * 100);
    }

    public function firstName(): string
    {
        return (string) str($this->name)->trim()->before(' ');
    }

    /**
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function isStaff(): bool
    {
        return $this->type === self::TypeStaff;
    }

    public function hasRole(string $roleName): bool
    {
        return $this->roles->contains('name', $roleName);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(Role::SuperAdmin);
    }

    public function isDeveloper(): bool
    {
        return $this->hasRole(Role::Developer);
    }

    /**
     * Admins and developers pass every permission check.
     */
    public function hasFullAccess(): bool
    {
        return $this->isSuperAdmin() || $this->isDeveloper();
    }

    /**
     * The largest discount this staff member may give, from their roles.
     */
    public function maxDiscountPercent(): int
    {
        return (int) $this->roles->max('max_discount_percent');
    }

    public function hasPermission(string $permissionName): bool
    {
        return $this->roles
            ->loadMissing('permissions')
            ->contains(fn (Role $role): bool => $role->permissions->contains('name', $permissionName));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'joined_on' => 'date',
            'date_of_birth' => 'date',
            'is_active' => 'boolean',
            'class_level' => 'integer',
            'last_login_at' => 'datetime',
            'devices_locked_at' => 'datetime',
        ];
    }
}
