<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * E-book delivery. The files live on the private disk (never under
 * public/) and open only for the signed-in customer whose account holds
 * the order, once the payment is verified, for books that order bought as
 * e-books. A shared link alone opens nothing.
 */
class EbookController extends Controller
{
    private const HEADERS = [
        'X-Robots-Tag' => 'noindex, nofollow',
    ];

    /**
     * The online reader (the book's own HTML edition).
     */
    public function read(Order $order, Book $book): Response
    {
        $this->authorizeAccess($order, $book);

        if (! $this->exists($book->ebook_reader_path)) {
            return $this->download($order, $book);
        }

        return $this->private(response()->file(Storage::disk('local')->path($book->ebook_reader_path), [
            ...self::HEADERS,
            'Content-Type' => 'text/html; charset=UTF-8',
        ]));
    }

    public function download(Order $order, Book $book): Response
    {
        $this->authorizeAccess($order, $book);

        abort_unless($this->exists($book->ebook_pdf_path), 404);

        return $this->private(response()->download(
            Storage::disk('local')->path($book->ebook_pdf_path),
            "{$book->slug}.pdf",
            [...self::HEADERS, 'Content-Type' => 'application/pdf'],
        ));
    }

    private function authorizeAccess(Order $order, Book $book): void
    {
        abort_unless($order->user_id !== null && $order->user_id === Auth::guard('customer')->id(), 404);

        $order->loadMissing('items.book.bundleItems');

        abort_unless($order->ebooksAreUnlocked() && $order->ebookBooks()->contains('id', $book->id), 404);
    }

    /**
     * Paid files must never sit in a shared or browser cache.
     */
    private function private(Response $response): Response
    {
        $response->setPrivate();
        $response->setMaxAge(0);
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }

    private function exists(?string $path): bool
    {
        return $path !== null && Storage::disk('local')->exists($path);
    }
}
