@use('App\Support\Localization')
@use('App\Support\PhoneNumber')

@php
    $hotline = $siteContact['hotline'];

    // Menu items follow admin → Settings → Website sections: switched-off parts never appear.
    $sellsCourses = $siteFeatures->enabled('courses');
    $sellsBooks = $siteFeatures->enabled('books');

    $freeLearning = array_values(array_filter([
        $siteFeatures->enabled('videos') ? ['label' => __('site.nav.learn'), 'url' => Localization::route('learn.index'), 'active' => 'learn.*', 'icon' => 'play'] : null,
        $siteFeatures->enabled('arena') ? ['label' => __('site.nav.arena'), 'url' => Localization::route('arena.index'), 'active' => 'arena.*', 'icon' => 'target'] : null,
    ]));

    $navigation = array_values(array_filter([
        $sellsCourses ? ['label' => __('site.nav.courses'), 'url' => Localization::route('courses.index'), 'active' => 'courses.*'] : null,
        ['label' => __('site.nav.olympiad'), 'url' => Localization::route('olympiad.index'), 'active' => 'olympiad.*'],
        $sellsBooks ? ['label' => __('site.nav.books'), 'url' => Localization::route('books.index'), 'active' => 'books.*'] : null,
        count($freeLearning) === 1 ? $freeLearning[0] : null,
        $sellsCourses ? ['label' => __('site.nav.teachers'), 'url' => Localization::route('teachers.index'), 'active' => 'teachers.*'] : null,
    ]));

    // "Home" comes first, so visitors who do not know the logo is a link can still find it.
    $homeLink = ['label' => __('site.nav.home'), 'url' => Localization::route('home'), 'active' => 'home'];

    // "About us" always comes last, after the free-learning dropdown.
    $aboutLink = ['label' => __('site.nav.about'), 'url' => Localization::route('pages.show', ['page' => 'about']), 'active' => null];

    $isActive = fn (?string $pattern): bool => $pattern !== null
        && (request()->routeIs($pattern) || request()->routeIs("en.{$pattern}"));

    $accountLink = $customer
        ? ['label' => $customer->firstName(), 'url' => Localization::route('account.dashboard')]
        : ['label' => __('account.nav.login'), 'url' => Localization::route('account.login')];

    // Main call to action: start learning (course site) or buy books (book shop).
    $primaryCta = $sellsCourses
        ? ['label' => __('site.cta.start_learning'), 'url' => Localization::route('start')]
        : ($sellsBooks
            ? ['label' => __('site.cta.buy_books'), 'url' => Localization::route('books.index')]
            : ['label' => __('site.nav.olympiad'), 'url' => Localization::route('olympiad.index')]);
@endphp

<header
    x-data="{ menuOpen: false }"
    x-on:keydown.escape.window="menuOpen = false"
    class="sticky top-0 z-40 border-b border-line/70 bg-canvas/90 backdrop-blur supports-[backdrop-filter]:bg-canvas/75"
>
    <div class="container-page flex h-16 items-center justify-between gap-4 lg:h-20">
        <a href="{{ Localization::route('home') }}" class="-m-1 rounded-lg p-1" aria-label="{{ __('site.brand') }}">
            <x-logo class="h-9 w-auto lg:h-11" />
        </a>

        {{-- Seven menu items need about 1280px; below that the menu button is used. --}}
        <nav aria-label="{{ __('site.nav.label') }}" class="hidden xl:block">
            <ul class="flex items-center gap-1">
                <li>
                    <a
                        href="{{ $homeLink['url'] }}"
                        @if ($isActive('home')) aria-current="page" @endif
                        @class([
                            'rounded-full whitespace-nowrap px-3 py-2 text-[0.95rem] font-medium transition-colors hover:bg-surface-muted hover:text-ink',
                            'text-ink' => $isActive('home'),
                            'text-ink-muted' => ! $isActive('home'),
                        ])
                    >{{ $homeLink['label'] }}</a>
                </li>

                {{-- Programs dropdown, built from the database --}}
                @if ($sellsCourses)
                <li x-data="{ open: false }" x-on:click.outside="open = false" class="relative">
                    <button
                        type="button"
                        x-on:click="open = ! open"
                        x-bind:aria-expanded="open"
                        @class([
                            'inline-flex cursor-pointer items-center gap-1 rounded-full whitespace-nowrap px-3 py-2 text-[0.95rem] font-medium transition-colors hover:bg-surface-muted hover:text-ink',
                            'text-ink' => $isActive('programs.*'),
                            'text-ink-muted' => ! $isActive('programs.*'),
                        ])
                    >
                        {{ __('site.nav.programs') }}
                        <x-icon name="chevron-down" class="size-4" />
                    </button>
                    <div
                        x-show="open"
                        x-cloak
                        x-transition.opacity.duration.150ms
                        class="absolute top-full left-0 mt-2 w-72 rounded-2xl bg-surface-raised p-2 shadow-card ring-1 ring-line"
                    >
                        @foreach ($navPrograms as $program)
                            <a href="{{ Localization::route('programs.show', ['program' => $program]) }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-ink hover:bg-surface-muted">
                                <span class="grid size-8 place-items-center rounded-lg bg-brand-soft text-brand"><x-icon :name="$program->icon ?: 'layers'" class="size-4" /></span>
                                {{ $program->translate('name') }}
                            </a>
                        @endforeach
                        <a href="{{ Localization::route('programs.index') }}" class="mt-1 flex items-center justify-between rounded-xl px-3 py-2 text-sm font-semibold text-accent-ink hover:bg-surface-muted">
                            {{ __('site.nav.all_programs') }} <x-icon name="arrow-right" class="size-4" />
                        </a>
                    </div>
                </li>
                @endif

                @foreach ($navigation as $item)
                    <li>
                        <a
                            href="{{ $item['url'] }}"
                            @if ($isActive($item['active'])) aria-current="page" @endif
                            @class([
                                'rounded-full whitespace-nowrap px-3 py-2 text-[0.95rem] font-medium transition-colors hover:bg-surface-muted hover:text-ink',
                                'text-ink' => $isActive($item['active']),
                                'text-ink-muted' => ! $isActive($item['active']),
                            ])
                        >{{ $item['label'] }}</a>
                    </li>
                @endforeach

                {{-- Free learning dropdown (videos + Exam Arena) when both are on --}}
                @if (count($freeLearning) > 1)
                    <li x-data="{ open: false }" x-on:click.outside="open = false" class="relative">
                        <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" class="inline-flex cursor-pointer items-center gap-1 rounded-full px-3 py-2 text-[0.95rem] font-medium whitespace-nowrap text-ink-muted transition-colors hover:bg-surface-muted hover:text-ink">
                            {{ __('site.nav.free_learning') }}
                            <x-icon name="chevron-down" class="size-4" />
                        </button>
                        <div x-show="open" x-cloak x-transition.opacity.duration.150ms class="absolute top-full right-0 mt-2 w-60 rounded-2xl bg-surface-raised p-2 shadow-card ring-1 ring-line">
                            @foreach ($freeLearning as $item)
                                <a href="{{ $item['url'] }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-ink hover:bg-surface-muted">
                                    <span class="grid size-8 place-items-center rounded-lg bg-brand-soft text-brand"><x-icon :name="$item['icon']" class="size-4" /></span>
                                    {{ $item['label'] }}
                                </a>
                            @endforeach
                        </div>
                    </li>
                @endif

                <li><a href="{{ $aboutLink['url'] }}" class="rounded-full px-3 py-2 text-[0.95rem] font-medium whitespace-nowrap text-ink-muted transition-colors hover:bg-surface-muted hover:text-ink">{{ $aboutLink['label'] }}</a></li>
            </ul>
        </nav>

        <div class="flex items-center gap-2">
            @if ($hotline)
                <a href="tel:{{ PhoneNumber::forTelLink($hotline) }}" class="hidden items-center gap-2 text-sm 2xl:flex">
                    <span class="grid size-9 place-items-center rounded-full bg-brand-soft text-brand">
                        <x-icon name="phone" class="size-4" />
                    </span>
                    <span class="leading-tight">
                        <span class="block text-xs text-ink-subtle">{{ __('site.hotline') }}</span>
                        <span class="block font-semibold text-ink">{{ Localization::digits($hotline) }}</span>
                    </span>
                </a>
            @endif

            {{-- Hidden by a wrapper: the components' own display class would override "hidden". --}}
            <div class="hidden md:block"><x-theme-switcher /></div>
            <div class="hidden sm:block"><x-locale-switcher /></div>

            {{-- Customer account: "Log in" for guests, the account dashboard once signed in --}}
            <a
                href="{{ $accountLink['url'] }}"
                @class([
                    'inline-flex h-10 items-center gap-2 rounded-full pr-4 pl-1.5 text-sm font-semibold whitespace-nowrap text-ink ring-1 ring-line ring-inset transition-colors hover:bg-surface-muted',
                    'bg-brand-soft' => $customer,
                ])
            >
                <span @class(['grid size-7 place-items-center rounded-full', 'bg-brand text-brand-ink' => $customer, 'bg-surface-muted text-ink-muted' => ! $customer])>
                    @if ($customer)
                        <span class="text-xs font-bold">{{ mb_substr($customer->name, 0, 1) }}</span>
                    @else
                        <x-icon name="user" class="size-4" />
                    @endif
                </span>
                <span class="max-w-28 truncate">{{ $accountLink['label'] }}</span>
            </a>

            <div class="hidden md:block">
                <x-button :href="$primaryCta['url']" size="sm">
                    {{ $primaryCta['label'] }}
                    <x-icon name="arrow-right" class="size-4" />
                </x-button>
            </div>

            <button
                type="button"
                class="grid size-10 cursor-pointer place-items-center rounded-full text-ink ring-1 ring-line ring-inset xl:hidden"
                x-on:click="menuOpen = ! menuOpen"
                x-bind:aria-expanded="menuOpen"
                aria-controls="mobile-menu"
            >
                <span class="sr-only" x-text="menuOpen ? @js(__('site.nav.close_menu')) : @js(__('site.nav.open_menu'))">{{ __('site.nav.open_menu') }}</span>
                <x-icon name="menu" class="size-5" x-show="! menuOpen" />
                <x-icon name="close" class="size-5" x-show="menuOpen" x-cloak />
            </button>
        </div>
    </div>

    {{-- Mobile menu --}}
    <div id="mobile-menu" x-show="menuOpen" x-cloak x-transition.opacity.duration.150ms class="max-h-[calc(100dvh-4rem)] overflow-y-auto border-t border-line bg-canvas xl:hidden">
        <nav aria-label="{{ __('site.nav.label') }}" class="container-page py-4">
            <a href="{{ $homeLink['url'] }}" class="mb-3 flex items-center gap-3 rounded-xl border-b border-line px-3 py-3 text-lg font-semibold text-ink hover:bg-surface-muted">
                <x-icon name="home" class="size-5 text-brand" /> {{ $homeLink['label'] }}
            </a>
            @if ($sellsCourses)
                <p class="px-3 pb-1 text-xs font-semibold tracking-wide text-ink-subtle">{{ __('site.nav.programs') }}</p>
                <ul class="mb-3 grid gap-1 border-b border-line pb-3">
                    @foreach ($navPrograms as $program)
                        <li>
                            <a href="{{ Localization::route('programs.show', ['program' => $program]) }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium text-ink hover:bg-surface-muted">
                                <x-icon :name="$program->icon ?: 'layers'" class="size-4 text-brand" />
                                {{ $program->translate('name') }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif

            <ul class="grid gap-1">
                @foreach (count($freeLearning) > 1 ? [...$navigation, ...$freeLearning, $aboutLink] : [...$navigation, $aboutLink] as $item)
                    <li><a href="{{ $item['url'] }}" class="block rounded-xl px-3 py-3 text-lg font-medium text-ink hover:bg-surface-muted">{{ $item['label'] }}</a></li>
                @endforeach
                @if ($sellsBooks)
                    <li><a href="{{ Localization::route('orders.track') }}" class="block rounded-xl px-3 py-3 text-lg font-medium text-ink hover:bg-surface-muted">{{ __('site.nav.track_order') }}</a></li>
                @endif
                @if ($customer)
                    <li><a href="{{ Localization::route('account.dashboard') }}" class="block rounded-xl px-3 py-3 text-lg font-medium text-ink hover:bg-surface-muted">{{ __('account.nav.my_account') }}</a></li>
                @else
                    <li><a href="{{ Localization::route('account.register') }}" class="block rounded-xl px-3 py-3 text-lg font-medium text-ink hover:bg-surface-muted">{{ __('account.nav.register') }}</a></li>
                @endif
            </ul>

            <div class="mt-4 grid gap-4 border-t border-line pt-4">
                <x-button :href="$primaryCta['url']" size="lg" class="w-full">
                    {{ $primaryCta['label'] }}
                    <x-icon name="arrow-right" class="size-5" />
                </x-button>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <x-theme-switcher :with-labels="true" />
                    <x-locale-switcher />
                </div>
            </div>
        </nav>
    </div>
</header>
