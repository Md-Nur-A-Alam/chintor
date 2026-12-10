<?php

namespace App\Http\Controllers\Site;

use App\Enums\BookFormat;
use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookController extends Controller
{
    /**
     * The shop, with filters in the URL (so a filtered list can be shared):
     * search, class, format, author, "on discount now" and sorting. The
     * catalogue is small, so filtering runs on the loaded books, which lets
     * it use the same price and discount rules as the rest of the site.
     */
    public function index(Request $request): View
    {
        $all = Book::query()
            ->published()
            ->with(['authors', 'bundleItems'])
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->get();

        $filters = [
            'q' => trim($request->string('q')->toString()),
            'class' => $request->integer('class') ?: null,
            'format' => in_array($request->string('format')->toString(), ['print', 'ebook'], true) ? $request->string('format')->toString() : null,
            'author' => $request->integer('author') ?: null,
            'discount' => $request->boolean('discount'),
            'sort' => in_array($request->string('sort')->toString(), ['newest', 'price_asc', 'price_desc'], true) ? $request->string('sort')->toString() : null,
        ];

        $books = $all
            ->filter(fn (Book $book): bool => $this->matches($book, $filters))
            ->when($filters['sort'] === 'newest', fn ($books) => $books->sortByDesc('published_at'))
            ->when($filters['sort'] === 'price_asc', fn ($books) => $books->sortBy(fn (Book $book): int => $this->lowestPrice($book)))
            ->when($filters['sort'] === 'price_desc', fn ($books) => $books->sortByDesc(fn (Book $book): int => $this->lowestPrice($book)))
            ->values();

        return view('site.books.index', [
            'books' => $books,
            'total' => $all->count(),
            'filters' => $filters,
            'isFiltered' => array_filter($filters) !== [],
            'authors' => $all->flatMap->authors->unique('id')->sortBy(fn ($author) => $author->translate('name'))->values(),
        ]);
    }

    /**
     * @param  array{q: string, class: ?int, format: ?string, author: ?int, discount: bool, sort: ?string}  $filters
     */
    private function matches(Book $book, array $filters): bool
    {
        if ($filters['q'] !== '') {
            $haystack = collect([$book->translate('title', 'bn'), $book->translate('title', 'en'), $book->translate('subtitle', 'bn'), ...$book->authors->flatMap(fn ($author) => [$author->translate('name', 'bn'), $author->translate('name', 'en')])])->filter()->implode(' ');

            if (mb_stripos($haystack, $filters['q']) === false) {
                return false;
            }
        }

        if ($filters['class'] !== null && ($book->class_from === null || $book->class_from > $filters['class'] || ($book->class_to ?? $book->class_from) < $filters['class'])) {
            return false;
        }

        if ($filters['format'] === 'print' && ! $book->sells_print) {
            return false;
        }

        if ($filters['format'] === 'ebook' && ! $book->sellsEbook()) {
            return false;
        }

        if ($filters['author'] !== null && ! $book->authors->contains('id', $filters['author'])) {
            return false;
        }

        return ! $filters['discount'] || $book->discountIsRunning(BookFormat::Print) || ($book->sellsEbook() && $book->discountIsRunning(BookFormat::Ebook));
    }

    private function lowestPrice(Book $book): int
    {
        $prices = array_map(fn (BookFormat $format): int => $book->priceFor($format), $book->availableFormats() ?: [BookFormat::Print]);

        return min($prices);
    }

    public function show(Book $book): View
    {
        abort_unless($book->isPublished(), 404);

        $book->load(['authors', 'program', 'bundleItems']);

        $reviews = $book->reviews()->visible()->with('user')->orderByDesc('is_featured')->latest('id')->get();
        $myReview = auth('customer')->check() ? $book->reviews()->where('user_id', auth('customer')->id())->first() : null;

        return view('site.books.show', compact('book', 'reviews', 'myReview'));
    }
}
