@use('App\Support\Districts')
@use('App\Support\Localization')
@use('App\Support\Money')

<x-site.account-shell :title="$order->reference" :subtitle="__('account.orders.placed_on', ['date' => Localization::digits($order->created_at->format('d/m/Y'))])">
    <a href="{{ Localization::route('account.orders.index') }}" class="mb-5 inline-flex items-center gap-1 text-sm font-semibold text-accent-ink hover:underline">
        <x-icon name="chevron-left" class="size-4" /> {{ __('account.orders.back') }}
    </a>

    <div class="grid gap-6 xl:grid-cols-[1fr_20rem]">
        <div class="grid content-start gap-6">
            <x-card>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold text-ink">{{ __('account.orders.progress') }}</h2>
                    <x-badge :tone="$order->status->tone()">{{ $order->status->label() }}</x-badge>
                </div>
                @include('site.orders.partials.progress')
                @include('site.orders.partials.ebook-access')
            </x-card>

            <x-card :title="__('account.orders.items_title')">
                <ul class="grid gap-3 text-sm">
                    @foreach ($order->items as $item)
                        <li class="flex items-start justify-between gap-4">
                            <span class="flex items-center gap-3">
                                @if ($item->book?->cover_url)
                                    <img src="{{ $item->book->cover_url }}" alt="" class="h-14 w-10 rounded-md object-cover ring-1 ring-line" loading="lazy">
                                @endif
                                <span>
                                    <span class="block font-semibold text-ink">{{ $item->title_snapshot }}</span>
                                    <span class="mt-1 inline-flex items-center gap-2 text-ink-subtle">
                                        <x-badge :tone="$item->format->tone()">{{ __("site.book.formats.{$item->format->value}") }}</x-badge>
                                        @if ($item->format->needsShipping())
                                            × {{ Localization::digits($item->quantity) }}
                                        @endif
                                    </span>
                                </span>
                            </span>
                            <span class="font-semibold text-ink">{{ Money::taka($item->line_total) }}</span>
                        </li>
                    @endforeach
                </ul>

                <dl class="mt-5 grid gap-2 border-t border-line pt-4 text-sm">
                    <div class="flex justify-between"><dt class="text-ink-muted">{{ __('account.orders.subtotal') }}</dt><dd>{{ Money::taka($order->subtotal) }}</dd></div>
                    @if ($order->discount_amount > 0)
                        <div class="flex justify-between"><dt class="text-ink-muted">{{ __('site.coupon.discount_line') }}</dt><dd class="text-brand">−{{ Money::taka($order->discount_amount) }}</dd></div>
                    @endif
                    @if ($order->needsShipping())
                        <div class="flex justify-between"><dt class="text-ink-muted">{{ __('account.orders.delivery') }}</dt><dd>{{ Money::taka($order->delivery_charge) }}</dd></div>
                    @endif
                    <div class="flex justify-between text-base font-bold"><dt>{{ __('site.checkout.total') }}</dt><dd class="text-accent-ink">{{ Money::taka($order->total) }}</dd></div>
                </dl>
            </x-card>
        </div>

        <div class="grid content-start gap-6">
            <x-card :title="$order->needsShipping() ? __('account.orders.delivery_to') : __('site.book.formats.ebook')">
                <p class="font-semibold text-ink">{{ $order->customer_name }}</p>
                <p class="text-sm text-ink-muted">{{ $order->phone }}@if ($order->alt_phone) · {{ $order->alt_phone }}@endif</p>
                @if ($order->needsShipping())
                    <p class="mt-2 text-sm text-ink-muted">{{ collect([$order->shipping_address, $order->upazila, $order->district ? Districts::label($order->district) : null])->filter()->join(', ') }}</p>
                @else
                    <p class="mt-2 text-sm text-ink-muted">{{ __('account.orders.ebook_only') }}</p>
                @endif
            </x-card>

            @if ($order->payments->isNotEmpty())
                <x-card :title="__('account.orders.payment')">
                    <ul class="grid gap-3 text-sm">
                        @foreach ($order->payments as $payment)
                            <li class="flex items-center justify-between gap-3">
                                <span>
                                    <span class="block font-semibold text-ink">{{ $payment->method->label() }} · {{ Money::taka($payment->amount) }}</span>
                                    <span class="block font-mono text-xs text-ink-subtle">{{ $payment->transaction_id }}</span>
                                </span>
                                <x-badge :tone="$payment->status->tone()">{{ trans()->has("account.orders.payment_status.{$payment->status->value}") ? __("account.orders.payment_status.{$payment->status->value}") : $payment->status->label() }}</x-badge>
                            </li>
                        @endforeach
                    </ul>
                </x-card>
            @endif

            <p class="rounded-2xl bg-surface-muted p-4 text-sm text-ink-muted">{{ __('account.orders.need_help') }}</p>
        </div>
    </div>
</x-site.account-shell>
