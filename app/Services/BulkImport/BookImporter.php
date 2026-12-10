<?php

namespace App\Services\BulkImport;

use App\Enums\PublishStatus;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookFile;
use App\Services\BookFileLibrary;
use App\Support\TranslatableInput;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Bulk "Books". A book is a duplicate when its slug or Bangla title is
 * already taken. Cover, PDF and HTML are matched by exact file name against
 * the book file library; a name that does not match is a warning (the book
 * is still saved and the file can be linked by hand later).
 */
class BookImporter extends BulkImporter
{
    /**
     * @var array<string, true>
     */
    private array $knownSlugs = [];

    /**
     * @var array<string, true>
     */
    private array $knownTitles = [];

    public function __construct(private readonly BookFileLibrary $library) {}

    public function key(): string
    {
        return 'books';
    }

    public function label(): string
    {
        return 'বই';
    }

    public function permission(): string
    {
        return 'books.manage';
    }

    public function columns(): array
    {
        return [
            'slug' => 'লিংকের নাম — ইংরেজি ছোট হাতের অক্ষর ও ড্যাশ (যেমন tutul-khondo-5)',
            'title_bn' => 'বইয়ের বাংলা নাম',
            'title_en' => '(ঐচ্ছিক) ইংরেজি নাম',
            'subtitle_bn' => '(ঐচ্ছিক) বাংলা উপশিরোনাম',
            'description_bn' => '(ঐচ্ছিক) বাংলা বিবরণ',
            'description_en' => '(ঐচ্ছিক) ইংরেজি বিবরণ',
            'authors' => '(ঐচ্ছিক) লেখক, কমা দিয়ে আলাদা',
            'pages' => '(ঐচ্ছিক) পৃষ্ঠা সংখ্যা',
            'class_from' => '(ঐচ্ছিক) শ্রেণি থেকে, ০–১২',
            'class_to' => '(ঐচ্ছিক) শ্রেণি পর্যন্ত, ০–১২',
            'sale_formats' => 'print (হার্ড কপি) / ebook / both',
            'regular_price' => 'হার্ড কপির দাম (৳) — print বা both হলে বাধ্যতামূলক',
            'discounted_price' => '(ঐচ্ছিক) ছাড়ের দাম, মেইন দামের কম',
            'discount_starts_at' => '(ঐচ্ছিক) হার্ড কপির ছাড় শুরুর সময়, যেমন 2026-12-20 10:00 — ফাঁকা থাকলে এখনই',
            'discount_ends_at' => '(ঐচ্ছিক) হার্ড কপির ছাড় শেষের সময়, যেমন 2026-12-31 23:59 — দিলে কাউন্টডাউন দেখাবে, ফাঁকা থাকলে ছাড় চলতে থাকবে',
            'stock_quantity' => '(ঐচ্ছিক) স্টক',
            'ebook_regular_price' => 'ই-বুকের দাম (৳) — ebook বা both হলে বাধ্যতামূলক',
            'ebook_discounted_price' => '(ঐচ্ছিক) ই-বুকের ছাড়ের দাম',
            'ebook_discount_starts_at' => '(ঐচ্ছিক) ই-বুকের ছাড় শুরুর সময়',
            'ebook_discount_ends_at' => '(ঐচ্ছিক) ই-বুকের ছাড় শেষের সময়',
            'status' => '(ঐচ্ছিক) draft / published — ফাঁকা থাকলে draft',
            'cover_file' => '(ঐচ্ছিক) কভার ছবির ফাইলের নাম, হুবহু (যেমন vol-5.jpg)',
            'pdf_file' => '(ঐচ্ছিক) PDF ফাইলের নাম',
            'html_file' => '(ঐচ্ছিক) HTML ই-বুকের ফাইলের নাম',
        ];
    }

    public function sampleRows(): array
    {
        return [[
            'slug' => 'tutul-khondo-5',
            'title_bn' => 'তুতুলের অঙ্ক খাতা — খণ্ড ৫',
            'title_en' => 'Tutul’s Maths Notebook — Volume 5',
            'subtitle_bn' => 'নতুন খণ্ড',
            'description_bn' => 'বইয়ের সংক্ষিপ্ত বিবরণ।',
            'description_en' => '',
            'authors' => 'মো. নূর এ আলম',
            'pages' => '240',
            'class_from' => '3',
            'class_to' => '6',
            'sale_formats' => 'both',
            'regular_price' => '450',
            'discounted_price' => '400',
            'discount_starts_at' => '',
            'discount_ends_at' => '2026-12-31 23:59',
            'stock_quantity' => '30',
            'ebook_regular_price' => '250',
            'ebook_discounted_price' => '',
            'ebook_discount_starts_at' => '',
            'ebook_discount_ends_at' => '',
            'status' => 'draft',
            'cover_file' => 'tutul-khondo-5-cover.jpg',
            'pdf_file' => 'tutul-khondo-5.pdf',
            'html_file' => 'tutul-khondo-5.html',
        ]];
    }

    public function prepare(): void
    {
        $this->knownSlugs = Book::withTrashed()->pluck('slug')->mapWithKeys(fn (string $slug): array => [$slug => true])->all();
        $this->knownTitles = Book::withTrashed()->get()->mapWithKeys(fn (Book $book): array => [self::titleKey((string) $book->translate('title', 'bn')) => true])->all();
    }

    public function handle(array $row, bool $dryRun): void
    {
        $title = $row['title_bn'] ?? '';
        $slug = Str::slug($row['slug'] ?? '');

        if ($title === '' || mb_strlen($title) > 200) {
            throw new RowRejected('title_bn: বাংলা নাম দিন (সর্বোচ্চ ২০০ অক্ষর)।');
        }

        if ($slug === '' || strlen($slug) > 120) {
            throw new RowRejected('slug: ইংরেজি অক্ষর-সংখ্যা ও ড্যাশ দিয়ে লিংকের নাম দিন।');
        }

        $format = strtolower($row['sale_formats'] ?? '');

        if (! in_array($format, ['print', 'ebook', 'both'], true)) {
            throw new RowRejected('sale_formats: print, ebook বা both লিখুন।');
        }

        $sellsPrint = $format !== 'ebook';
        $sellsEbook = $format !== 'print';

        $prices = [
            'regular_price' => $this->money($row, 'regular_price', $sellsPrint),
            'discounted_price' => $this->money($row, 'discounted_price', false),
            'ebook_regular_price' => $this->money($row, 'ebook_regular_price', $sellsEbook),
            'ebook_discounted_price' => $this->money($row, 'ebook_discounted_price', false),
        ];

        if ($prices['discounted_price'] !== null && $prices['discounted_price'] >= (int) $prices['regular_price']) {
            throw new RowRejected('discounted_price: মেইন দামের চেয়ে কম হতে হবে।');
        }

        if ($prices['ebook_discounted_price'] !== null && $prices['ebook_discounted_price'] >= (int) $prices['ebook_regular_price']) {
            throw new RowRejected('ebook_discounted_price: ই-বুকের মেইন দামের চেয়ে কম হতে হবে।');
        }

        $windows = [
            'discount_starts_at' => $this->moment($row, 'discount_starts_at'),
            'discount_ends_at' => $this->moment($row, 'discount_ends_at'),
            'ebook_discount_starts_at' => $this->moment($row, 'ebook_discount_starts_at'),
            'ebook_discount_ends_at' => $this->moment($row, 'ebook_discount_ends_at'),
        ];

        foreach (['discount' => 'discount_', 'ebook' => 'ebook_discount_'] as $prefix) {
            $start = $windows[$prefix.'starts_at'];
            $end = $windows[$prefix.'ends_at'];

            if ($start !== null && $end !== null && $end->lte($start)) {
                throw new RowRejected("{$prefix}ends_at: শেষের সময় শুরুর সময়ের পরে হতে হবে।");
            }
        }

        $numbers = [];

        foreach (['pages' => [1, 5000], 'class_from' => [0, 12], 'class_to' => [0, 12], 'stock_quantity' => [0, 1000000]] as $column => [$min, $max]) {
            $value = $row[$column] ?? '';

            if ($value !== '' && (! ctype_digit($value) || (int) $value < $min || (int) $value > $max)) {
                throw new RowRejected("{$column}: {$min} থেকে {$max}-এর মধ্যে সংখ্যা দিন।");
            }

            $numbers[$column] = $value === '' ? null : (int) $value;
        }

        $status = strtolower($row['status'] ?? '') ?: 'draft';

        if (! in_array($status, ['draft', 'published'], true)) {
            throw new RowRejected('status: draft বা published লিখুন।');
        }

        if (isset($this->knownSlugs[$slug])) {
            throw RowRejected::duplicate("এই slug-এর বই আগেই আছে ({$slug})।");
        }

        if (isset($this->knownTitles[self::titleKey($title)])) {
            throw RowRejected::duplicate('এই নামের বই আগেই আছে।');
        }

        $files = [];

        foreach (['cover_file' => BookFile::Cover, 'pdf_file' => BookFile::Pdf, 'html_file' => BookFile::Html] as $column => $kind) {
            $name = $row[$column] ?? '';

            if ($name === '') {
                continue;
            }

            $file = $this->library->findByName($kind, $name);

            if ($file === null) {
                $this->warn("{$column}: “{$name}” নামের ফাইল লাইব্রেরিতে নেই।");
            } elseif ($file->book_id !== null) {
                $this->warn("{$column}: “{$name}” অন্য বইয়ে ব্যবহৃত, জোড়া হয়নি।");
            } else {
                $files[] = $file;
            }
        }

        $this->knownSlugs[$slug] = true;
        $this->knownTitles[self::titleKey($title)] = true;

        if ($dryRun) {
            return;
        }

        $book = Book::create([
            'slug' => $slug,
            'title' => TranslatableInput::text(['bn' => $title, 'en' => $row['title_en'] ?? '']),
            'subtitle' => TranslatableInput::text(['bn' => $row['subtitle_bn'] ?? '']),
            'description' => TranslatableInput::text(['bn' => $row['description_bn'] ?? '', 'en' => $row['description_en'] ?? '']),
            'pages' => $numbers['pages'],
            'class_from' => $numbers['class_from'],
            'class_to' => $numbers['class_to'],
            'language' => 'bn',
            'sells_print' => $sellsPrint,
            'sells_ebook' => $sellsEbook,
            'regular_price' => (int) $prices['regular_price'],
            'discounted_price' => $prices['discounted_price'],
            'stock_quantity' => (int) $numbers['stock_quantity'],
            'ebook_regular_price' => $prices['ebook_regular_price'],
            'ebook_discounted_price' => $prices['ebook_discounted_price'],
            ...$windows,
            'status' => PublishStatus::from($status),
            'published_at' => $status === 'published' ? now() : null,
        ]);

        $this->attachAuthors($book, (string) ($row['authors'] ?? ''));

        foreach ($files as $file) {
            $this->library->link($book, $file);
        }
    }

    /**
     * An optional date and time cell; a bad value rejects the row.
     *
     * @param  array<string, string>  $row
     */
    private function moment(array $row, string $column): ?Carbon
    {
        $value = trim($row[$column] ?? '');

        if ($value === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            throw new RowRejected("{$column}: তারিখ ও সময় ঠিক নয় (লিখুন যেমন 2026-12-31 23:59)।");
        }
    }

    /**
     * @param  array<string, string>  $row
     */
    private function money(array $row, string $column, bool $required): ?int
    {
        $value = $row[$column] ?? '';

        if ($value === '') {
            return $required ? throw new RowRejected("{$column}: দাম দিন।") : null;
        }

        if (! ctype_digit($value) || (int) $value > 1000000) {
            throw new RowRejected("{$column}: দাম শুধু সংখ্যায় দিন (০–১০,০০,০০০)।");
        }

        return (int) $value;
    }

    private function attachAuthors(Book $book, string $names): void
    {
        $ids = collect(explode(',', $names))->map(fn (string $name): string => trim($name))->filter()->map(function (string $name): int {
            $author = Author::query()->where('name->bn', $name)->first()
                ?? Author::create(['name' => ['bn' => $name, 'en' => null], 'slug' => Str::slug($name) ?: 'author-'.Str::lower(Str::random(8))]);

            return $author->id;
        });

        $book->authors()->sync($ids);
    }

    private static function titleKey(string $title): string
    {
        return md5(preg_replace('/[\s\p{P}\p{S}]+/u', '', mb_strtolower($title)) ?? '');
    }
}
