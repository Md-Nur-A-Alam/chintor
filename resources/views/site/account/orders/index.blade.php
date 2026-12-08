@use('App\Support\PhoneNumber')
@use('App\Support\Localization')
@use('App\Support\Money')

<x-site.account-shell :title="__('account.orders.title')" :subtitle="__('account.orders.subtitle')">
    <div class="grid gap-6">
        @if ($orders->isEmpty())
            <div class="grid justify-items-center gap-4 rounded-card bg-surface p-10 text-center shadow-card ring-1 ring-line">
                <span class="grid size-14 place-items-center rounded-2xl bg-brand-soft text-brand"><x-icon name="truck" class="size-7" /></span>
                <p class="text-ink-muted">{{ __('account.orders.empty') }}</p>
                <x-button :href="Localization::route('books.index')">{{ __('account.dashboard.browse_books') }} <x-icon name="arrow-right" class="size-4" /></x-button>
            </div>
        @else
            <ul class="grid gap-3">
                @foreach ($orders as $order)
                    <li>
                        <a href="{{ Localization::route('account.orders.show', ['order' => $order->reference]) }}" class="flex flex-col gap-3 rounded-card bg-surface p-5 shadow-card ring-1 ring-line transition hover:ring-line-strong sm:flex-row sm:items-center sm:justify-between">
                            <span class="min-w-0">
                                <span class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono font-bold text-ink">{{ $order->reference }}</span>
                                    <x-badge :tone="$order->status->tone()">{{ $order->status->label() }}</x-badge>
                                </span>
                                <span class="mt-1 block truncate text-sm text-ink-muted">{{ $order->items->pluck('title_snapshot')->join(', ') }}</span>
                                <span class="mt-1 block text-xs text-ink-subtle">{{ __('account.orders.placed_on', ['date' => Localization::digits($order->created_at->format('d/m/Y'))]) }}</span>
                            </span>
                            <span class="flex shrink-0 items-center gap-4">
                                <span class="text-lg font-bold text-ink">{{ Money::taka($order->total) }}</span>
                                <span class="inline-flex items-center gap-1 text-sm font-semibold text-accent-ink">{{ __('account.orders.view') }} <x-icon name="chevron-right" class="size-4" /></span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>

            {{ $orders->links() }}
        @endif

        <x-card :title="__('account.orders.claim_title')" :description="__('account.orders.claim_body')">
            <form method="POST" action="{{ Localization::route('account.orders.claim') }}" class="grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                @csrf
                <x-form.field name="reference" :label="__('site.track.reference')" placeholder="CH-O-2611-0001" required />
                <x-form.field name="phone" type="tel" :label="__('site.track.phone')" :value="PhoneNumber::forDisplay($customer->phone)" placeholder="01XXXXXXXXX" required />
                <x-button type="submit" variant="brand">{{ __('account.orders.claim_submit') }}</x-button>
            </form>
        </x-card>
    </div>
</x-site.account-shell>
