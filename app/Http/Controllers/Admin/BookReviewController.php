<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Books → Reviews: feature the best reviews (shown first on the book page)
 * and hide the ones that should not be public.
 */
class BookReviewController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->query('show');

        return view('admin.book-reviews.index', [
            'reviews' => BookReview::query()->with(['book', 'user'])
                ->when($filter === 'featured', fn ($query) => $query->where('is_featured', true))
                ->when($filter === 'hidden', fn ($query) => $query->where('is_hidden', true))
                ->latest('id')->paginate(30)->withQueryString(),
            'filter' => $filter,
        ]);
    }

    public function update(Request $request, BookReview $bookReview): RedirectResponse
    {
        $data = $request->validate(['action' => ['required', 'in:feature,unfeature,hide,show']]);

        match ($data['action']) {
            'feature' => $bookReview->update(['is_featured' => true, 'is_hidden' => false]),
            'unfeature' => $bookReview->update(['is_featured' => false]),
            'hide' => $bookReview->update(['is_hidden' => true, 'is_featured' => false]),
            'show' => $bookReview->update(['is_hidden' => false]),
        };

        return back()->with('status', 'রিভিউ আপডেট হয়েছে।');
    }

    public function reply(Request $request, BookReview $bookReview): RedirectResponse
    {
        $data = $request->validate(['staff_reply' => ['nullable', 'string', 'max:1000']]);
        $reply = trim((string) ($data['staff_reply'] ?? ''));

        $bookReview->update(['staff_reply' => $reply === '' ? null : $reply, 'replied_at' => $reply === '' ? null : now()]);

        return back()->with('status', $reply === '' ? 'রিপ্লাই সরানো হয়েছে।' : 'রিপ্লাই সেভ হয়েছে।');
    }

    public function destroy(BookReview $bookReview): RedirectResponse
    {
        $bookReview->delete();

        return back()->with('status', 'রিভিউ মুছে ফেলা হয়েছে।');
    }
}
