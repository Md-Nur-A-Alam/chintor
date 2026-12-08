@use('App\Enums\OrderStatus')
@use('App\Models\Order')
@use('App\Support\Localization')

{{--
    Customer-facing progress steps of an order, and the courier tracking
    code once shipped. Cancelled/returned orders show only their badge.
    E-book-only orders stop at "confirmed": nothing is packed or shipped.
--}}
@php
    $steps = $order->needsShipping()
        ? [OrderStatus::PendingVerification, OrderStatus::Confirmed, OrderStatus::Packed, OrderStatus::Shipped, OrderStatus::Delivered]
        : [OrderStatus::PendingVerification, OrderStatus::Confirmed];
    $currentIndex = array_search($order->status, $steps, true);

    // An e-book order marked delivered still counts as finished.
    if ($currentIndex === false && ! $order->needsShipping() && $order->ebooksAreUnlocked()) {
        $currentIndex = count($steps) - 1;
    }
@endphp

@if ($currentIndex !== false)
    <ol @class(['mt-6 grid gap-2 text-center text-xs', 'grid-cols-5' => count($steps) === 5, 'grid-cols-2' => count($steps) === 2])>
        @foreach ($steps as $index => $step)
            <li class="grid justify-items-center gap-2">
                <span @class([
                    'grid size-9 place-items-center rounded-full font-bold',
                    'bg-accent text-on-accent' => $index <= $currentIndex,
                    'bg-surface-muted text-ink-subtle' => $index > $currentIndex,
                ])>{{ Localization::digits($index + 1) }}</span>
                <span @class(['text-ink font-semibold' => $index === $currentIndex, 'text-ink-subtle' => $index !== $currentIndex])>{{ $step->label() }}</span>
            </li>
        @endforeach
    </ol>
@endif

@if ($order->tracking_code)
    <p class="mt-6 rounded-xl bg-brand-soft px-4 py-3 text-sm text-brand">
        {{ __('site.track.courier', ['courier' => Order::COURIERS[$order->courier] ?? $order->courier, 'code' => $order->tracking_code]) }}
    </p>
@endif
