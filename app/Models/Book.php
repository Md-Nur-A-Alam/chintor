<?php

namespace App\Models;

use App\Enums\BookFormat;
use App\Enums\OrderStatus;
use App\Enums\PublishStatus;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\Publishable;
use App\Support\YouTube;
use Carbon\CarbonInterface;
use Database\Factories\BookFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * A book written by Chintor's own authors, sold as a printed copy
 * (couriered) and/or an e-book (read online or downloaded once the payment
 * is verified; the files stay on the private disk).
 *
 * A bundle (is_bundle, e.g. all four volumes of a series) is a book of its
 * own whose printed stock is that of its scarcest volume and whose e-book
 * opens every volume.
 */
class Book extends Model
{
    /** @use HasFactory<BookFactory> */
    use HasFactory, HasTranslations, Publishable, SoftDeletes;

    /**
     * Defaults matching the database, so a new model is right before it is reloaded.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_bundle' => false,
        'sells_print' => true,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'is_bundle',
        'isbn',
        'program_id',
        'title',
        'subtitle',
        'description',
        'table_of_contents',
        'audience',
        'learnings',
        'highlights',
        'class_from',
        'class_to',
        'cover_url',
        'sample_pages',
        'preview_pdf_path',
        'preview_videos',
        'pages',
        'edition',
        'published_year',
        'language',
        'regular_price',
        'discounted_price',
        'stock_quantity',
        'sells_print',
        'sells_ebook',
        'ebook_regular_price',
        'ebook_discounted_price',
        'discount_starts_at',
        'discount_ends_at',
        'ebook_discount_starts_at',
        'ebook_discount_ends_at',
        'ebook_pdf_path',
        'ebook_reader_path',
        'seo_title',
        'seo_description',
        'status',
        'published_at',
        'is_featured',
        'sort_order',
    ];

    /**
     * @return BelongsTo<Program, $this>
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /**
     * @return HasMany<BookReview, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(BookReview::class);
    }

    /**
     * @return BelongsToMany<Author, $this>
     */
    public function authors(): BelongsToMany
    {
        return $this->belongsToMany(Author::class);
    }

    /**
     * The volumes inside a bundle.
     *
     * @return BelongsToMany<Book, $this>
     */
    public function bundleItems(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'book_bundle_items', 'bundle_id', 'book_id')
            ->withPivot('sort_order')
            ->orderByPivot('sort_order');
    }

    /**
     * Printed price actually charged (the discounted one when lower).
     */
    public function payablePrice(): int
    {
        return $this->priceFor(BookFormat::Print);
    }

    public function priceFor(BookFormat $format): int
    {
        ['regular' => $regular, 'discounted' => $discounted] = $this->pricesFor($format);

        return $discounted !== null && $discounted < $regular ? $discounted : $regular;
    }

    /**
     * The discounted price is null outside its start/end time, so every
     * page and the order itself fall back to the regular price on their own.
     *
     * @return array{regular: int, discounted: ?int}
     */
    public function pricesFor(BookFormat $format): array
    {
        if ($format === BookFormat::Ebook) {
            return ['regular' => (int) $this->ebook_regular_price, 'discounted' => $this->discountIsRunning($format) ? $this->ebook_discounted_price : null];
        }

        return ['regular' => $this->regular_price, 'discounted' => $this->discountIsRunning($format) ? $this->discounted_price : null];
    }

    /**
     * Whether the discounted price applies right now (server time).
     */
    public function discountIsRunning(BookFormat $format): bool
    {
        $isEbook = $format === BookFormat::Ebook;
        $price = $isEbook ? $this->ebook_discounted_price : $this->discounted_price;
        $regular = $isEbook ? (int) $this->ebook_regular_price : $this->regular_price;

        if ($price === null || $price >= $regular) {
            return false;
        }

        $starts = $isEbook ? $this->ebook_discount_starts_at : $this->discount_starts_at;
        $ends = $isEbook ? $this->ebook_discount_ends_at : $this->discount_ends_at;

        return ($starts === null || $starts->isPast()) && ($ends === null || $ends->isFuture());
    }

    /**
     * When the running discount began, for the countdown's progress bar.
     */
    public function discountStartsAt(BookFormat $format): ?CarbonInterface
    {
        return $format === BookFormat::Ebook ? $this->ebook_discount_starts_at : $this->discount_starts_at;
    }

    /**
     * When the running discount ends, for the countdown; null if it has no end.
     */
    public function discountEndsAt(BookFormat $format): ?CarbonInterface
    {
        if (! $this->discountIsRunning($format)) {
            return null;
        }

        return $format === BookFormat::Ebook ? $this->ebook_discount_ends_at : $this->discount_ends_at;
    }

    /**
     * Formats on sale right now, printed first.
     *
     * @return list<BookFormat>
     */
    public function availableFormats(): array
    {
        return array_values(array_filter([
            $this->sells_print && $this->isInStock() ? BookFormat::Print : null,
            $this->sellsEbook() ? BookFormat::Ebook : null,
        ]));
    }

    /**
     * Printed copies on hand; for a bundle, the stock of its scarcest volume.
     */
    public function availableStock(): int
    {
        if (! $this->is_bundle) {
            return $this->stock_quantity;
        }

        return (int) ($this->bundleItems->min('stock_quantity') ?? 0);
    }

    public function isInStock(): bool
    {
        return $this->availableStock() > 0;
    }

    /**
     * An e-book is on sale when staff switched it on, it has a price and
     * every volume it opens has a file.
     */
    public function sellsEbook(): bool
    {
        if (! $this->sells_ebook || $this->ebook_regular_price === null) {
            return false;
        }

        $volumes = $this->ebookVolumes();

        return $volumes->isNotEmpty() && $volumes->every(fn (Book $volume): bool => $volume->hasEbookFile());
    }

    /**
     * The books a purchase of this e-book opens: itself, or a bundle's volumes.
     *
     * @return Collection<int, Book>
     */
    public function ebookVolumes(): Collection
    {
        return $this->is_bundle ? $this->bundleItems->values()->toBase() : collect([$this]);
    }

    public function hasEbookFile(): bool
    {
        return collect([$this->ebook_pdf_path, $this->ebook_reader_path])
            ->filter()
            ->contains(fn (string $path): bool => Storage::disk('local')->exists($path));
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Copies sold in orders that went through (confirmed, packed, shipped or
     * delivered), across both formats. Pending, cancelled and returned
     * orders are not counted, so the number shown to customers is honest.
     */
    public function copiesSold(): int
    {
        return (int) OrderItem::query()
            ->where('book_id', $this->getKey())
            ->whereHas('order', fn ($query) => $query->whereIn('status', [
                OrderStatus::Confirmed, OrderStatus::Packed, OrderStatus::Shipped, OrderStatus::Delivered,
            ]))
            ->sum('quantity');
    }

    /**
     * Public URL of the "look inside" preview PDF, if one was uploaded.
     */
    public function previewPdfUrl(): ?string
    {
        return $this->preview_pdf_path ? Storage::disk('uploads')->url($this->preview_pdf_path) : null;
    }

    /**
     * YouTube video IDs of the optional preview videos, in the order entered.
     *
     * @return list<string>
     */
    public function previewVideoIds(): array
    {
        return array_values(array_unique(array_filter(array_map(fn (string $url): ?string => YouTube::videoId($url), $this->preview_videos ?? []))));
    }

    protected function casts(): array
    {
        return [
            'title' => 'array',
            'subtitle' => 'array',
            'description' => 'array',
            'table_of_contents' => 'array',
            'audience' => 'array',
            'learnings' => 'array',
            'highlights' => 'array',
            'sample_pages' => 'array',
            'preview_videos' => 'array',
            'seo_title' => 'array',
            'seo_description' => 'array',
            'status' => PublishStatus::class,
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'is_bundle' => 'boolean',
            'sells_print' => 'boolean',
            'sells_ebook' => 'boolean',
            'ebook_regular_price' => 'integer',
            'ebook_discounted_price' => 'integer',
            'regular_price' => 'integer',
            'discounted_price' => 'integer',
            'stock_quantity' => 'integer',
            'discount_starts_at' => 'datetime',
            'discount_ends_at' => 'datetime',
            'ebook_discount_starts_at' => 'datetime',
            'ebook_discount_ends_at' => 'datetime',
        ];
    }
}
