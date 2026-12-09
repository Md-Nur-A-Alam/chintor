<?php

namespace App\Models;

use Database\Factories\BookReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A logged-in customer's star rating, opinion and optional photo for a
 * book. "Verified" means the customer has a live order for that book.
 */
class BookReview extends Model
{
    /** @use HasFactory<BookReviewFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = ['book_id', 'user_id', 'rating', 'body', 'image_url', 'staff_reply', 'replied_at', 'is_verified_purchase', 'is_featured', 'is_hidden'];

    /**
     * @return BelongsTo<Book, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->where('is_hidden', false);
    }

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_verified_purchase' => 'boolean',
            'is_featured' => 'boolean',
            'is_hidden' => 'boolean',
            'replied_at' => 'datetime',
        ];
    }
}
