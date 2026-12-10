<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A file in the book file library: a cover image, an e-book PDF or an
 * HTML reader, found by its exact file name when books are bulk-uploaded.
 */
class BookFile extends Model
{
    public const Cover = 'cover';

    public const Pdf = 'pdf';

    public const Html = 'html';

    public const Sample = 'sample';

    public const Preview = 'preview';

    /**
     * @var array<string, array{label: string, extensions: list<string>, disk: string, directory: string, max_kb: int}>
     */
    public const Kinds = [
        self::Cover => ['label' => 'কভার ছবি', 'extensions' => ['jpg', 'jpeg', 'png', 'webp'], 'disk' => 'uploads', 'directory' => 'book-covers', 'max_kb' => 5120],
        self::Pdf => ['label' => 'ই-বুক PDF', 'extensions' => ['pdf'], 'disk' => 'local', 'directory' => 'book-library/pdf', 'max_kb' => 102400],
        self::Html => ['label' => 'HTML ই-বুক (অনলাইন রিডার)', 'extensions' => ['html', 'htm'], 'disk' => 'local', 'directory' => 'book-library/html', 'max_kb' => 51200],
        self::Sample => ['label' => 'ভেতরের পাতার ছবি (প্রিভিউ)', 'extensions' => ['jpg', 'jpeg', 'png', 'webp'], 'disk' => 'uploads', 'directory' => 'book-samples', 'max_kb' => 5120],
        self::Preview => ['label' => 'প্রিভিউ PDF (ভেতরের পাতা)', 'extensions' => ['pdf'], 'disk' => 'uploads', 'directory' => 'book-previews', 'max_kb' => 20480],
    ];

    /**
     * @var list<string>
     */
    protected $fillable = ['kind', 'name', 'name_key', 'disk', 'path', 'url', 'size', 'book_id'];

    /**
     * @return BelongsTo<Book, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    #[Scope]
    protected function unused(Builder $query): void
    {
        $query->whereNull('book_id');
    }

    #[Scope]
    protected function ofKind(Builder $query, string $kind): void
    {
        $query->where('kind', $kind);
    }

    public static function keyFor(string $name): string
    {
        return mb_strtolower(trim($name));
    }
}
