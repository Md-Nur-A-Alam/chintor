@use('App\Support\Localization')
@use('App\Support\Money')

<x-layouts.app :title="__('site.track.title')" :noindex="true">
    <x-site.page-hero :title="__('site.track.title')" :subtitle="__('site.track.subtitle')">
        <form method="GET" class="mt-6 grid max-w-2xl gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
            <x-form.field name="reference" :label="__('site.track.reference')" :value="$reference" placeholder="CH-O-2611-0001" required />
            <x-form.field name="phone" type="tel" :label="__('site.track.phone')" :value="request('phone')" placeholder="01XXXXXXXXX" required />
            <x-button type="submit" variant="brand">{{ __('site.track.submit') }}</x-button>
        </form>
    </x-site.page-hero>

    <div class="container-page py-10">
        @if ($searched && ! $order)
            <p class="rounded-2xl bg-accent-soft px-5 py-4 text-accent-ink">{{ __('site.track.not_found') }}</p>
        @elseif ($order)
            <div class="max-w-3xl rounded-card bg-surface p-6 shadow-card ring-1 ring-line">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="font-mono text-xl font-bold text-ink">{{ $order->reference }}</p>
                    <x-badge :tone="$order->status->tone()">{{ $order->status->label() }}</x-badge>
                </div>

                @include('site.orders.partials.progress')

                <ul class="mt-6 grid gap-2 border-t border-line pt-4 text-sm">
                    @foreach ($order->items as $item)
                        <li class="flex justify-between"><span>{{ $item->title_snapshot }} × {{ Localization::digits($item->quantity) }}</span><span>{{ Money::taka($item->line_total) }}</span></li>
                    @endforeach
                    <li class="flex justify-between font-bold"><span>{{ __('site.checkout.total') }}</span><span class="text-accent-ink">{{ Money::taka($order->total) }}</span></li>
                </ul>

                @include('site.orders.partials.ebook-access')
                @include('site.orders.partials.account-nudge')
            </div>
        @endif
    </div>
</x-layouts.app>
