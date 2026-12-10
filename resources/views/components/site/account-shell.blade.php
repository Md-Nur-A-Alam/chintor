@use('App\Support\PhoneNumber')
@use('App\Services\CustomerDevices')
@use('App\Support\Localization')

@props([
    'title',
    'subtitle' => null,
])

{{--
    Frame for every signed-in account page: the account menu (a sidebar on
    large screens, a scrollable tab row on phones) beside the page content.
--}}
@php
    $menu = array_values(array_filter([
        ['label' => __('account.nav.dashboard'), 'route' => 'account.dashboard', 'icon' => 'home'],
        $siteFeatures->enabled('books') ? ['label' => __('account.nav.orders'), 'route' => 'account.orders.*', 'url' => Localization::route('account.orders.index'), 'icon' => 'truck'] : null,
        $siteFeatures->enabled('books') ? ['label' => __('account.nav.library'), 'route' => 'account.library', 'icon' => 'book'] : null,
        $siteFeatures->enabled('arena') ? ['label' => __('account.nav.exams'), 'route' => 'account.exams', 'icon' => 'target'] : null,
        ['label' => __('account.nav.profile'), 'route' => 'account.profile.*', 'url' => Localization::route('account.profile.edit'), 'icon' => 'user'],
    ]));

    $isActive = fn (string $pattern): bool => request()->routeIs($pattern) || request()->routeIs("en.{$pattern}");
@endphp

<x-layouts.app :title="$title" :noindex="true">
    <div class="container-page grid grid-cols-1 gap-8 py-8 lg:grid-cols-[16rem_1fr] lg:py-12">
        <aside class="min-w-0 lg:sticky lg:top-28 lg:self-start">
            <div class="hidden items-center gap-3 px-2 pb-5 lg:flex">
                <a href="{{ Localization::route('account.profile.edit') }}" title="{{ __('account.nav.profile') }}" class="shrink-0"><x-avatar :user="$customer" size="size-11" class="text-lg" /></a>
                <span class="min-w-0">
                    <span class="block truncate font-semibold text-ink">{{ $customer->name }}</span>
                    <span class="block truncate text-sm text-ink-subtle">{{ PhoneNumber::forDisplay($customer->phone) ?? $customer->email }}</span>
                </span>
            </div>

            <nav aria-label="{{ __('account.nav.label') }}" class="-mx-4 overflow-x-auto px-4 lg:mx-0 lg:overflow-visible lg:px-0">
                <ul class="flex gap-2 lg:grid lg:gap-1">
                    @foreach ($menu as $item)
                        @php($active = $isActive($item['route']))
                        <li class="shrink-0">
                            <a
                                href="{{ $item['url'] ?? Localization::route($item['route']) }}"
                                @if ($active) aria-current="page" @endif
                                @class([
                                    'flex items-center gap-3 rounded-full px-4 py-2.5 text-sm font-semibold whitespace-nowrap transition-colors lg:rounded-xl',
                                    'bg-brand text-brand-ink' => $active,
                                    'bg-surface text-ink-muted ring-1 ring-line hover:text-ink lg:bg-transparent lg:ring-0 lg:hover:bg-surface-muted' => ! $active,
                                ])
                            >
                                <x-icon :name="$item['icon']" class="size-4" /> {{ $item['label'] }}
                            </a>
                        </li>
                    @endforeach
                    <li class="shrink-0 lg:mt-3 lg:border-t lg:border-line lg:pt-3">
                        <form method="POST" action="{{ Localization::route('account.logout') }}">
                            @csrf
                            <button type="submit" class="flex w-full cursor-pointer items-center gap-3 rounded-full bg-surface px-4 py-2.5 text-sm font-semibold whitespace-nowrap text-ink-muted ring-1 ring-line transition-colors hover:text-accent-ink lg:rounded-xl lg:bg-transparent lg:ring-0 lg:hover:bg-surface-muted">
                                <x-icon name="logout" class="size-4" /> {{ __('account.nav.logout') }}
                            </button>
                        </form>
                    </li>
                </ul>
            </nav>
        </aside>

        <div class="min-w-0">
            <header class="mb-6">
                <h1 class="text-3xl font-bold tracking-tight text-ink sm:text-4xl">{{ $title }}</h1>
                @if ($subtitle)
                    <p class="mt-2 text-ink-muted">{{ $subtitle }}</p>
                @endif
            </header>

            @if (session('status'))
                <p role="status" class="mb-6 rounded-2xl bg-brand-soft px-5 py-4 font-medium text-brand">{{ session('status') }}</p>
            @endif

            @if (session('linked_orders'))
                <p role="status" class="mb-6 rounded-2xl bg-brand-soft px-5 py-4 font-medium text-brand">{{ __('account.linked_orders', ['count' => Localization::digits(session('linked_orders'))]) }}</p>
            @endif

            @if ($customer->devices()->count() >= CustomerDevices::limit())
                <p role="alert" class="mb-6 flex items-start gap-3 rounded-2xl bg-accent-soft px-5 py-4 text-sm font-medium text-accent-ink">
                    <x-icon name="alert" class="mt-0.5 size-5" /> {{ __('account.devices.last_slot', ['limit' => Localization::digits(CustomerDevices::limit())]) }}
                </p>
            @endif

            {{ $slot }}
        </div>
    </div>
</x-layouts.app>
