<?php

namespace App\Console\Commands;

use App\Enums\PublishStatus;
use App\Models\Author;
use App\Models\Book;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Adds "তুতুলের অঙ্ক খাতা" (four volumes and the complete set) to the
 * book shop, and copies each volume's e-book files from the book folder to
 * the private disk (storage/app/private/ebooks/<book id>/).
 *
 * Safe to run again: books are matched by slug, and prices, stock and
 * texts already saved in the admin panel are left as they are (use --reset
 * to write the original values again). Covers and look-inside pages are in
 * public/images/books.
 *
 * Pricing (set by the founder, 2026-12-03), whole taka:
 *   print  regular = pages × 2.2, discounted = pages × 2
 *   e-book regular = pages × 1.2, discounted = pages × 1
 *   set    print discounted = pages × 1.7, e-book discounted = pages × 0.7
 */
class ImportTutulBooks extends Command
{
    protected $signature = 'chintor:import-tutul-books
        {source? : The "Final books" folder (default: public/assets/Book/Final books)}
        {--reset : Overwrite prices, stock and texts already saved in the admin panel}';

    protected $description = 'Add the four volumes of তুতুলের অঙ্ক খাতা and the complete set, with their e-book files';

    private const STOCK = 30;

    private const AUTHOR = ['bn' => 'মো. নূর এ আলম', 'en' => 'Md. Nur A Alam'];

    /**
     * @var array<int, array{pages: int, subtitle: array{bn: string, en: string}, description: array{bn: string, en: string}, contents: array{bn: list<string>, en: list<string>}}>
     */
    private const VOLUMES = [
        1 => [
            'pages' => 360,
            'subtitle' => ['bn' => 'পাটিগণিত ও সংখ্যাবোধ', 'en' => 'Arithmetic & Number Sense'],
            'description' => [
                'bn' => 'খণ্ড ১-এ সংখ্যার সাথে বন্ধুত্ব: স্থানীয় মান, চার প্রক্রিয়ার দ্রুত হিসাব, ভগ্নাংশ-দশমিক-শতকরা, অনুপাত, কথায় অঙ্ক (বয়স, পা, সারি), গতি-সময়-কাজ, ঘড়ি-ক্যালেন্ডার আর গড় — ৯টি অধ্যায়।',
                'en' => 'Volume 1 makes friends with numbers: place value, quick calculation, fractions, decimals and percentages, ratio, word problems (ages, legs, rows), speed, time and work, clocks and calendars, and averages — nine chapters.',
            ],
            'contents' => [
                'bn' => ['প্রাথমিক ধারণা', 'স্থানীয় মান ও অঙ্ক', 'চার প্রক্রিয়া ও দ্রুত হিসাব', 'ভগ্নাংশ, দশমিক ও শতকরা', 'অনুপাত ও ঐকিক নিয়ম', 'কথায় অঙ্ক: বয়স, পা, সারি', 'গতি, সময় ও কাজ', 'ঘড়ি ও ক্যালেন্ডার', 'গড়'],
                'en' => ['First ideas', 'Place value and digits', 'The four operations and quick calculation', 'Fractions, decimals and percentages', 'Ratio and the unitary method', 'Word problems: ages, legs, rows', 'Speed, time and work', 'Clocks and calendars', 'Averages'],
            ],
        ],
        2 => [
            'pages' => 240,
            'subtitle' => ['bn' => 'সংখ্যাতত্ত্ব, প্যাটার্ন ও বীজগণিত', 'en' => 'Number Theory, Patterns & Algebra'],
            'description' => [
                'bn' => 'খণ্ড ২-এ সংখ্যাদের স্বভাব চেনা: জোড়-বিজোড়, বিভাজ্যতার নিয়ম, গুণনীয়ক-গুণিতক-মৌলিক, গসাগু-লসাগু, ভাগশেষ ও চক্র; তারপর সংখ্যার প্যাটার্ন আর অজানা রাশি ও সমীকরণ দিয়ে বীজগণিতের ভিত — ৭টি অধ্যায়।',
                'en' => 'Volume 2 gets to know how numbers behave: odd and even, divisibility, factors, multiples and primes, GCD and LCM, remainders and cycles; then number patterns and unknowns and equations to lay the ground for algebra — seven chapters.',
            ],
            'contents' => [
                'bn' => ['জোড় ও বিজোড়', 'বিভাজ্যতার নিয়ম', 'গুণনীয়ক, গুণিতক ও মৌলিক', 'গসাগু ও লসাগু', 'ভাগশেষ ও চক্র', 'সংখ্যার প্যাটার্ন ও ধারা', 'অজানা রাশি ও সমীকরণ'],
                'en' => ['Odd and even', 'Divisibility rules', 'Factors, multiples and primes', 'GCD and LCM', 'Remainders and cycles', 'Number patterns and sequences', 'Unknowns and equations'],
            ],
        ],
        3 => [
            'pages' => 228,
            'subtitle' => ['bn' => 'জ্যামিতি ও পরিমাপ', 'en' => 'Geometry & Measurement'],
            'description' => [
                'bn' => 'খণ্ড ৩-এ রেখা আর আকৃতির জগৎ: রেখা ও কোণ, ত্রিভুজ, পরিসীমা ও ক্ষেত্রফল, ক্ষেত্রফলের কৌশল, কাগজ ভাঁজ ও আকৃতি কাটা, আর চিত্রে আকৃতি গণনা — ৬টি অধ্যায়।',
                'en' => 'Volume 3 explores lines and shapes: lines and angles, triangles, perimeter and area, area tricks, paper folding and cutting shapes, and counting shapes in figures — six chapters.',
            ],
            'contents' => [
                'bn' => ['রেখা ও কোণ', 'ত্রিভুজ', 'পরিসীমা ও ক্ষেত্রফল', 'ক্ষেত্রফলের কৌশল', 'কাগজ ভাঁজ ও আকৃতি কাটা', 'চিত্র গণনা'],
                'en' => ['Lines and angles', 'Triangles', 'Perimeter and area', 'Area tricks', 'Paper folding and cutting shapes', 'Counting figures'],
            ],
        ],
        4 => [
            'pages' => 260,
            'subtitle' => ['bn' => 'গণনা, সম্ভাবনা, যুক্তি ও ধাঁধা', 'en' => 'Counting, Probability, Logic & Puzzles'],
            'description' => [
                'bn' => 'খণ্ড ৪-এ না পরে, না ছুঁয়ে, শুধু মাথা খাটিয়ে গোনা: তালিকা ও কেস, যোগ ও গুণের নিয়ম, সাজানো, পরিপূরক গণনা, সিঁড়ি ও পথ, কবুতরের খোপ; তারপর সত্যবাদী-মিথ্যাবাদী, সারণি দিয়ে যুক্তি আর সবচেয়ে কম-সবচেয়ে বেশি — ৯টি অধ্যায়।',
                'en' => 'Volume 4 counts with the head alone: lists and cases, the addition and multiplication rules, arrangements, complementary counting, stairs and paths, the pigeonhole principle; then truth-tellers and liars, logic grids, and least and most — nine chapters.',
            ],
            'contents' => [
                'bn' => ['তালিকা ও কেস', 'যোগ ও গুণের নিয়ম', 'সাজানো', 'পরিপূরক গণনা', 'সিঁড়ি ও পথ', 'কবুতরের খোপ', 'সত্যবাদী ও মিথ্যাবাদী', 'সারণি দিয়ে যুক্তি', 'সবচেয়ে কম, সবচেয়ে বেশি'],
                'en' => ['Lists and cases', 'Addition and multiplication rules', 'Arrangements', 'Complementary counting', 'Stairs and paths', 'The pigeonhole principle', 'Truth-tellers and liars', 'Logic with tables', 'Least and most'],
            ],
        ],
    ];

    private const SERIES_INTRO = [
        'bn' => "তুতুল ক্লাস ফোরে পড়ে। তার পরিকল্পনা সোজা — আগে বিখ্যাত হবে, তারপর অঙ্ক শিখবে। মিতু বলে ক্রমটা উল্টো, আর তাই এই খাতা। হাতে লেখা ডায়েরির মতো পাতায়, গল্প আর মজার ছবির মধ্য দিয়ে গণিত অলিম্পিয়াডের প্রস্তুতি — প্রাইমারি (৩য় থেকে ৫ম শ্রেণি)।\n\nপ্রতিটি অধ্যায়ে: “বুঝে নিই” (নতুন কথা, ছবিসহ), “তোমার পালা” (তখনই করে দেখা), “ট্রিকস কার্ড” (সব কৌশল এক পাতায়), “অনুশীলনী” (সহজ থেকে একটু কঠিন) আর “অলিম্পিয়াড কর্নার” (বাংলাদেশ গণিত অলিম্পিয়াডের আগের বছরের আসল প্রশ্ন)।",
        'en' => "Tutul is in class four. His plan is simple: become famous first, learn maths later. Mitu says the order is the other way round — hence this notebook. Hand-lettered diary pages, a story and funny drawings carry primary-level (class 3–5) maths olympiad preparation.\n\nEvery chapter has “Let's understand” (new ideas with pictures), “Your turn” (try it at once), a “Tricks card” (every trick on one page), “Exercises” (easy to a little hard) and an “Olympiad corner” (real past questions from the Bangladesh Mathematical Olympiad).",
    ];

    public function handle(): int
    {
        $source = rtrim((string) ($this->argument('source') ?? public_path('assets/Book/Final books')), '/\\');

        if (! is_dir($source)) {
            $this->error("Book folder not found: {$source}");

            return self::FAILURE;
        }

        DB::transaction(function () use ($source): void {
            $author = Author::query()->where('name->bn', self::AUTHOR['bn'])->first()
                ?? Author::create(['name' => self::AUTHOR, 'slug' => 'md-nur-a-alam']);

            $volumes = [];

            foreach (self::VOLUMES as $number => $volume) {
                $book = $this->saveBook("tutuler-onko-khata-{$number}", [
                    'title' => ['bn' => "তুতুলের অঙ্ক খাতা — খণ্ড {$this->bangla($number)}", 'en' => "Tutul's Maths Notebook — Volume {$number}"],
                    'subtitle' => $volume['subtitle'],
                    'description' => [
                        'bn' => $volume['description']['bn']."\n\n".self::SERIES_INTRO['bn'],
                        'en' => $volume['description']['en']."\n\n".self::SERIES_INTRO['en'],
                    ],
                    'table_of_contents' => $volume['contents'],
                    'pages' => $volume['pages'],
                    'cover_url' => "/images/books/tutul-vol{$number}.webp",
                    'sample_pages' => array_map(fn (int $page): string => "/images/books/samples/tutul-vol{$number}-p{$page}.webp", [3, 10, 15, 26]),
                    ...$this->prices($volume['pages'], printDiscount: 2.0, ebookDiscount: 1.0),
                    'stock_quantity' => self::STOCK,
                    'sort_order' => $number + 1,
                    'is_featured' => true,
                ]);

                $book->authors()->syncWithoutDetaching([$author->id]);
                $this->copyEbookFiles($book, $source, $number);
                $volumes[] = $book;
            }

            $totalPages = array_sum(array_column(self::VOLUMES, 'pages'));

            $set = $this->saveBook('tutuler-onko-khata-set', [
                'is_bundle' => true,
                'title' => ['bn' => 'তুতুলের অঙ্ক খাতা — সম্পূর্ণ সেট (৪ খণ্ড)', 'en' => "Tutul's Maths Notebook — Complete Set (4 volumes)"],
                'subtitle' => ['bn' => 'প্রাইমারি অলিম্পিয়াডের পুরো প্রস্তুতি একসাথে', 'en' => 'The whole primary olympiad preparation together'],
                'description' => [
                    'bn' => "চারটি খণ্ড একসাথে, বিশেষ ছাড়ে: পাটিগণিত ও সংখ্যাবোধ, সংখ্যাতত্ত্ব-প্যাটার্ন-বীজগণিত, জ্যামিতি ও পরিমাপ, আর গণনা-সম্ভাবনা-যুক্তি-ধাঁধা — মোট {$this->bangla($totalPages)} পাতা। ই-বুক সেট কিনলে চারটি খণ্ডই অনলাইনে পড়া ও PDF নামানো যায়।\n\n".self::SERIES_INTRO['bn'],
                    'en' => "All four volumes together at a special price: arithmetic and number sense, number theory, patterns and algebra, geometry and measurement, and counting, probability, logic and puzzles — {$totalPages} pages in all. The e-book set opens all four volumes to read online or download as PDF.\n\n".self::SERIES_INTRO['en'],
                ],
                'table_of_contents' => [
                    'bn' => array_map(fn (int $number, array $volume): string => "খণ্ড {$this->bangla($number)}: {$volume['subtitle']['bn']}", array_keys(self::VOLUMES), self::VOLUMES),
                    'en' => array_map(fn (int $number, array $volume): string => "Volume {$number}: {$volume['subtitle']['en']}", array_keys(self::VOLUMES), self::VOLUMES),
                ],
                'pages' => $totalPages,
                'cover_url' => '/images/books/tutul-set.webp',
                'sample_pages' => ['/images/books/samples/tutul-vol1-p10.webp', '/images/books/samples/tutul-vol2-p10.webp', '/images/books/samples/tutul-vol3-p10.webp', '/images/books/samples/tutul-vol4-p10.webp'],
                ...$this->prices($totalPages, printDiscount: 1.7, ebookDiscount: 0.7),
                'stock_quantity' => 0,
                'sort_order' => 1,
                'is_featured' => true,
            ]);

            $set->authors()->syncWithoutDetaching([$author->id]);
            $set->bundleItems()->sync(collect($volumes)->mapWithKeys(fn (Book $book, int $index) => [$book->id => ['sort_order' => $index]])->all());
        });

        $this->info('তুতুলের অঙ্ক খাতা: ৪টি খণ্ড ও সম্পূর্ণ সেট তৈরি/হালনাগাদ হয়েছে।');

        return self::SUCCESS;
    }

    /**
     * New books get every value; existing ones keep what staff saved unless --reset.
     *
     * @param  array<string, mixed>  $values
     */
    private function saveBook(string $slug, array $values): Book
    {
        $book = Book::withTrashed()->firstWhere('slug', $slug);

        $always = [
            'slug' => $slug,
            'is_bundle' => $values['is_bundle'] ?? false,
            'class_from' => 3,
            'class_to' => 5,
            'language' => 'bn',
            'sells_print' => true,
            'sells_ebook' => true,
            'status' => PublishStatus::Published,
        ];

        if ($book === null) {
            return Book::create([...$always, ...$values, 'published_at' => now()]);
        }

        $book->restore();
        $book->update($this->option('reset') ? [...$always, ...$values] : $always);

        return $book;
    }

    /**
     * @return array{regular_price: int, discounted_price: int, ebook_regular_price: int, ebook_discounted_price: int}
     */
    private function prices(int $pages, float $printDiscount, float $ebookDiscount): array
    {
        return [
            'regular_price' => (int) round($pages * 2.2),
            'discounted_price' => (int) round($pages * $printDiscount),
            'ebook_regular_price' => (int) round($pages * 1.2),
            'ebook_discounted_price' => (int) round($pages * $ebookDiscount),
        ];
    }

    /**
     * Reader: the "Real e-Book style" HTML edition; download: the diary PDF.
     */
    private function copyEbookFiles(Book $book, string $source, int $number): void
    {
        $files = [
            'ebook_reader_path' => ["{$source}/Real e-Book style/chintor-realbook-vol{$number}.html", 'reader.html'],
            'ebook_pdf_path' => ["{$source}/khondo- ({$number})/chintor-diary-vol{$number}.pdf", 'book.pdf'],
        ];

        $paths = [];

        foreach ($files as $column => [$from, $name]) {
            if (! is_file($from)) {
                $this->warn("Missing: {$from}");

                continue;
            }

            $path = "ebooks/{$book->id}/{$name}";
            Storage::disk('local')->put($path, (string) file_get_contents($from));
            $paths[$column] = $path;
        }

        $book->update($paths);
    }

    private function bangla(int $number): string
    {
        return strtr((string) $number, ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯']);
    }
}
