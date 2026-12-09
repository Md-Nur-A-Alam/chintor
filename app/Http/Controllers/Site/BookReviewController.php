<?php

namespace App\Http\Controllers\Site;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookReview;
use App\Models\Order;
use App\Services\Media\MediaStorage;
use App\Services\Media\MediaStorageException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * A logged-in customer writes, edits or removes their own review of a book.
 */
class BookReviewController extends Controller
{
    public function store(Request $request, Book $book, MediaStorage $media): RedirectResponse
    {
        abort_unless($book->isPublished(), 404);

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'body' => ['required', 'string', 'min:5', 'max:2000'],
            'image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'remove_image' => ['nullable', 'boolean'],
        ]);

        $customer = $request->user('customer');
        $existing = BookReview::query()->where('book_id', $book->id)->where('user_id', $customer->id)->first();
        $imageUrl = $request->boolean('remove_image') ? null : $existing?->image_url;

        if ($request->hasFile('image')) {
            try {
                $imageUrl = $media->upload($request->file('image'), 'reviews', $customer->id)->url;
            } catch (MediaStorageException $exception) {
                throw ValidationException::withMessages(['image' => $exception->getMessage()]);
            }
        }

        BookReview::updateOrCreate(
            ['book_id' => $book->id, 'user_id' => $customer->id],
            [
                'rating' => $data['rating'],
                'body' => trim($data['body']),
                'image_url' => $imageUrl,
                'is_verified_purchase' => $this->hasBought($customer->id, $book),
            ],
        );

        return to_route('books.show', $book)->withFragment('reviews')->with('status', __('site.review.saved'));
    }

    public function destroy(Request $request, Book $book): RedirectResponse
    {
        BookReview::query()->where('book_id', $book->id)->where('user_id', $request->user('customer')->id)->delete();

        return to_route('books.show', $book)->withFragment('reviews')->with('status', __('site.review.deleted'));
    }

    private function hasBought(int $userId, Book $book): bool
    {
        return Order::query()
            ->where('user_id', $userId)
            ->whereNotIn('status', [OrderStatus::Cancelled, OrderStatus::Returned])
            ->whereHas('items', fn ($query) => $query->where('book_id', $book->id))
            ->exists();
    }
}
