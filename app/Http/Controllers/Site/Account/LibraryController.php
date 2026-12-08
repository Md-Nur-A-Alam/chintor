<?php

namespace App\Http\Controllers\Site\Account;

use App\Enums\BookFormat;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The customer's e-book shelf: everything bought as an e-book, with read
 * and PDF buttons, plus e-books still waiting for the payment check.
 */
class LibraryController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user('customer');

        $pendingTitles = $user->orders()
            ->with('items')
            ->where('status', OrderStatus::PendingVerification)
            ->get()
            ->flatMap(fn ($order) => $order->items->filter(fn (OrderItem $item): bool => $item->format === BookFormat::Ebook))
            ->pluck('title_snapshot')
            ->unique()
            ->values();

        return view('site.account.library', [
            'library' => $user->ebookLibrary(),
            'pendingTitles' => $pendingTitles,
        ]);
    }
}
