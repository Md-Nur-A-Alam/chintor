<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\View\View;

class BookController extends Controller
{
    public function index(): View
    {
        $books = Book::query()
            ->published()
            ->with(['authors', 'bundleItems'])
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->get();

        return view('site.books.index', compact('books'));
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
