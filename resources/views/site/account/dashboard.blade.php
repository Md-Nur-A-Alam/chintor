@use('App\Support\Localization')
@use('App\Support\Money')
@use('App\Support\PhoneNumber')

@php
    $completion = $user->profileCompletion();
    $arenaOn = $siteFeatures->enabled('arena');
    $booksOn = $siteFeatures->enabled('books');
    $whatsapp = PhoneNumber::whatsappUrl($siteContact['whatsapp'] ?? $siteContact['hotline'] ?? null);

    $stats = array_values(array_filter([
        $booksOn ? ['label' => __('account.dashboard.stats.orders'), 'value' => $orderCount, 'hint' => __('account.dashboard.stats.open_orders', ['count' => Localization::digits($openOrderCount)]), 'icon' => 'truck', 'url' => Localization::route('account.orders.index')] : null,
        $booksOn ? ['label' => __('account.dashboard.stats.ebooks'), 'value' => $ebookCount, 'hint' => __('account.dashboard.stats.ebooks_hint'), 'icon' => 'book', 'url' => Localization::route('account.library')] : null,
        $arenaOn ? ['label' => __('account.dashboard.stats.exams'), 'value' => $attemptCount, 'hint' => __('account.dashboard.stats.exams_hint'), 'icon' => 'target', 'url' => Localization::route('account.exams')] : null,
    ]));
@endphp

<x-site.account-shell :title="__('account.dashboard.greeting', ['name' => $user->firstName()])" :subtitle="__('account.dashboard.intro')">
    <div class="grid gap-6">
        @if ($completion < 100)
            <section class="flex flex-col gap-4 rounded-[1.5rem] bg-teal-900 p-6 text-white sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0 flex-1">
                    <p class="text-lg font-bold">{{ __('account.dashboard.complete_title', ['percent' => Localization::digits($completion)]) }}</p>
                    <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-white/15" role="progressbar" aria-valuenow="{{ $completion }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="h-full rounded-full bg-accent" style="width: {{ $completion }}%"></div>
                    </div>
                    <p class="mt-3 text-sm text-teal-100">{{ __('account.dashboard.complete_body') }}</p>
                </div>
                <x-button :href="Localization::route('account.profile.edit')" class="shrink-0">{{ __('account.dashboard.complete_cta') }} <x-icon name="arrow-right" class="size-4" /></x-button>
            </section>
        @endif

        <div @class(['grid gap-4', 'sm:grid-cols-3' => count($stats) === 3, 'sm:grid-cols-2' => count($stats) === 2])>
            @foreach ($stats as $stat)
                <a href="{{ $stat['url'] }}" class="group flex items-center gap-4 rounded-card bg-surface p-5 shadow-card ring-1 ring-line transition hover:-translate-y-0.5 hover:ring-line-strong">
                    <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-brand-soft text-brand"><x-icon :name="$stat['icon']" class="size-6" /></span>
                    <span>
                        <span class="block text-sm text-ink-muted">{{ $stat['label'] }}</span>
                        <span class="block text-2xl font-bold text-ink">{{ Localization::digits($stat['value']) }}</span>
                        <span class="block text-xs text-ink-subtle">{{ $stat['hint'] }}</span>
                    </span>
                </a>
            @endforeach
        </div>

        <div @class(['grid gap-6', 'xl:grid-cols-2' => $arenaOn && $booksOn])>
            @if ($booksOn)
            <x-card>
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold text-ink">{{ __('account.dashboard.recent_orders') }}</h2>
                    @if ($orderCount > 0)
                        <a href="{{ Localization::route('account.orders.index') }}" class="text-sm font-semibold text-accent-ink hover:underline">{{ __('account.dashboard.see_all') }}</a>
                    @endif
                </div>

                @forelse ($recentOrders as $order)
                    <a href="{{ Localization::route('account.orders.show', ['order' => $order->reference]) }}" class="flex items-center justify-between gap-3 border-t border-line py-3 first-of-type:border-t-0 first-of-type:pt-0 hover:text-accent-ink">
                        <span class="min-w-0">
                            <span class="block font-mono font-semibold text-ink">{{ $order->reference }}</span>
                            <span class="block truncate text-sm text-ink-muted">{{ $order->items->pluck('title_snapshot')->join(', ') }}</span>
                        </span>
                        <span class="grid shrink-0 justify-items-end gap-1">
                            <x-badge :tone="$order->status->tone()">{{ $order->status->label() }}</x-badge>
                            <span class="text-sm font-semibold text-ink">{{ Money::taka($order->total) }}</span>
                        </span>
                    </a>
                @empty
                    <div class="grid justify-items-start gap-3">
                        <p class="text-ink-muted">{{ __('account.dashboard.no_orders') }}</p>
                        <x-button :href="Localization::route('books.index')" size="sm">{{ __('account.dashboard.browse_books') }} <x-icon name="arrow-right" class="size-4" /></x-button>
                    </div>
                @endforelse
            </x-card>
            @endif

            @if ($arenaOn)
                <x-card>
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <h2 class="text-lg font-semibold text-ink">{{ __('account.dashboard.recent_exams') }}</h2>
                        @if ($attemptCount > 0)
                            <a href="{{ Localization::route('account.exams') }}" class="text-sm font-semibold text-accent-ink hover:underline">{{ __('account.dashboard.see_all') }}</a>
                        @endif
                    </div>

                    @forelse ($recentAttempts as $attempt)
                        <a href="{{ Localization::route('arena.attempts.result', ['attempt' => $attempt]) }}" class="flex items-center justify-between gap-3 border-t border-line py-3 first-of-type:border-t-0 first-of-type:pt-0 hover:text-accent-ink">
                            <span class="min-w-0">
                                <span class="block truncate font-semibold text-ink">{{ $attempt->exam?->translate('title') ?? __('account.exams.practice') }}</span>
                                <span class="block text-sm text-ink-muted">{{ Localization::digits($attempt->submitted_at->format('d/m/Y')) }}</span>
                            </span>
                            @if ($attempt->resultsArePublished())
                                <span class="shrink-0 text-lg font-bold text-accent-ink">{{ Localization::digits($attempt->scorePercent()) }}%</span>
                            @else
                                <x-badge>{{ __('account.exams.waiting') }}</x-badge>
                            @endif
                        </a>
                    @empty
                        <div class="grid justify-items-start gap-3">
                            <p class="text-ink-muted">{{ __('account.dashboard.no_exams') }}</p>
                            <x-button :href="Localization::route('arena.index')" variant="brand" size="sm">{{ __('account.dashboard.try_arena') }} <x-icon name="arrow-right" class="size-4" /></x-button>
                        </div>
                    @endforelse
                </x-card>
            @endif
        </div>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            @if ($booksOn)
                <a href="{{ Localization::route('books.index') }}" class="flex flex-col items-start gap-3 rounded-2xl bg-surface p-4 font-semibold text-ink ring-1 ring-line transition hover:ring-line-strong"><x-icon name="book" class="size-5 text-accent-ink" />{{ __('account.dashboard.quick.books') }}</a>
            @endif
            <a href="{{ Localization::route('olympiad.index') }}" class="flex flex-col items-start gap-3 rounded-2xl bg-surface p-4 font-semibold text-ink ring-1 ring-line transition hover:ring-line-strong"><x-icon name="star" class="size-5 text-accent-ink" />{{ __('account.dashboard.quick.olympiad') }}</a>
            @if ($arenaOn)
                <a href="{{ Localization::route('arena.index') }}" class="flex flex-col items-start gap-3 rounded-2xl bg-surface p-4 font-semibold text-ink ring-1 ring-line transition hover:ring-line-strong"><x-icon name="target" class="size-5 text-accent-ink" />{{ __('account.dashboard.quick.arena') }}</a>
            @endif
            @if ($whatsapp)
                <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="flex flex-col items-start gap-3 rounded-2xl bg-surface p-4 font-semibold text-ink ring-1 ring-line transition hover:ring-line-strong"><x-icon name="message" class="size-5 text-accent-ink" />{{ __('account.dashboard.quick.help') }}</a>
            @endif
        </div>
    </div>
</x-site.account-shell>
