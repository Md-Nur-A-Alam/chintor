<?php

namespace Cse\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One piece of the owner's progress, kept whole as JSON: answers (question
 * to chosen option), done (topics ticked) or watchlist (universities starred).
 */
class Progress extends Model
{
    public const KEYS = ['answers', 'done', 'watchlist', 'bookmarks'];

    public $timestamps = false;

    protected $connection = 'cse';

    protected $table = 'cse_progress';

    protected $fillable = ['admin_id', 'key', 'data', 'updated_at'];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'updated_at' => 'datetime',
        ];
    }
}
