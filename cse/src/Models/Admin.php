<?php

namespace Cse\Models;

use Cse\Database\Factories\AdminFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Someone who may sign in to CSE Pathway. This is not a Chintor account.
 */
class Admin extends Authenticatable
{
    /** @use HasFactory<AdminFactory> */
    use HasFactory;

    protected $connection = 'cse';

    protected $table = 'cse_admins';

    protected $fillable = ['name', 'email', 'password', 'daily_goal', 'last_study'];

    protected $hidden = ['password', 'remember_token'];

    protected static function newFactory(): AdminFactory
    {
        return AdminFactory::new();
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'daily_goal' => 'integer',
            'last_study' => 'array',
        ];
    }

    /**
     * @return HasMany<Progress, $this>
     */
    public function progress(): HasMany
    {
        return $this->hasMany(Progress::class, 'admin_id');
    }

    /**
     * @return HasMany<Attempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class, 'admin_id');
    }

    /**
     * @return HasMany<Review, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'admin_id');
    }
}
