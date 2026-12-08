<?php

namespace App\Http\Controllers\Site\Account;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        return view('site.account.orders.index', [
            'orders' => $request->user('customer')->orders()->with('items')->latest()->paginate(10),
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        abort_unless($order->user_id === $request->user('customer')->getKey(), 404);

        $order->load(['items.book.bundleItems', 'payments', 'deliveryZone']);

        return view('site.account.orders.show', compact('order'));
    }

    /**
     * Add an order placed before signing up (or as a guest) to the account.
     * It needs the same two facts as order tracking: the order number and
     * the phone it was placed with. Orders already in an account stay there.
     */
    public function claim(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reference' => ['required', 'string', 'max:30'],
            'phone' => ['required', 'string', 'max:20'],
        ], attributes: [
            'reference' => __('site.track.reference'),
            'phone' => __('site.track.phone'),
        ]);

        $order = Order::query()
            ->where('reference', str($validated['reference'])->trim()->upper()->toString())
            ->where('phone', PhoneNumber::normalize($validated['phone']))
            ->first();

        $userId = $request->user('customer')->getKey();

        if ($order === null || ($order->user_id !== null && $order->user_id !== $userId)) {
            return back()->withInput()->withErrors(['reference' => __('account.orders.claim_not_found')]);
        }

        $order->forceFill(['user_id' => $userId])->save();

        return back()->with('status', __('account.orders.claimed', ['reference' => $order->reference]));
    }
}
