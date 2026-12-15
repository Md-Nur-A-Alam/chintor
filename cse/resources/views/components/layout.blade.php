{{--
    CSE Pathway layout: its own header, sidebar and footer. Nothing here links
    to Chintor, and the site asks search engines not to index it.
--}}
@props(['title' => null])
@php
    $navigation = [
        'overview' => [['cse.dashboard', 'dashboard', 'M3 12l9-8 9 8M5 10v10h5v-6h4v6h5V10']],
        'practice' => [
            ['cse.review', 'review', 'M4 4v6h6M20 20v-6h-6M5 15a8 8 0 0014 3M19 9A8 8 0 005 6', [], 'due'],
            ['cse.exam', 'exam', 'M12 8v4l3 2M12 3a9 9 0 100 18 9 9 0 000-18z'],
            ['cse.flashcards', 'flashcards', 'M3 7h13v13H3zM8 4h13v13'],
            ['cse.bank', 'bank', 'M4 5a2 2 0 012-2h12v16H6a2 2 0 00-2 2zM4 19a2 2 0 012-2h12M9 7h6'],
            ['cse.archive', 'archive', 'M4 7h16v13H4zM3 4h18v3H3zM10 12h4'],
            ['cse.learn', 'learn', 'M3 6l9-3 9 3-9 3zM7 9v6c2 2 8 2 10 0V9M21 6v6'],
        ],
        'prepare' => [
            ['cse.planner', 'planner', 'M4 6h16v14H4zM4 10h16M8 3v5M16 3v5'],
            ['cse.topics', 'topics', 'M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01'],
            ['cse.prep', 'prep_lecturer', 'M12 3l2.5 5 5.5.8-4 3.9.9 5.5L12 15.6 7.1 18.2 8 12.7 4 8.8l5.5-.8z', ['lecturer']],
            ['cse.notes', 'notes', 'M6 3h9l4 4v14H6zM14 3v5h5M9 13h6M9 17h6'],
            ['cse.materials', 'materials', 'M12 3v12m0 0l-4-4m4 4l4-4M5 20h14'],
        ],
        'lecturer' => [
            ['cse.jobs', 'jobs', 'M4 7h16v12H4zM9 7V5h6v2'],
            ['cse.applications', 'applications', 'M9 4h6v3H9zM6 6h12v15H6zM9 12l2 2 4-4'],
            ['cse.universities', 'universities', 'M3 10l9-6 9 6M5 10v8M9 10v8M15 10v8M19 10v8M3 20h18'],
        ],
        'higher' => [
            ['cse.masters', 'masters', 'M2 9l10-5 10 5-10 5zM6 11v5c3 2 9 2 12 0v-5'],
            ['cse.prep', 'prep_masters', 'M12 3l2.5 5 5.5.8-4 3.9.9 5.5L12 15.6 7.1 18.2 8 12.7 4 8.8l5.5-.8z', ['masters']],
        ],
        'owner' => [
            ['cse.panel.index', 'owner', 'M12 15a3 3 0 100-6 3 3 0 000 6zM19.4 15a1.7 1.7 0 00.3 1.8l.1.1a2 2 0 11-2.8 2.8l-.1-.1a1.7 1.7 0 00-2.9 1.2V21a2 2 0 11-4 0v-.1a1.7 1.7 0 00-2.9-1.2l-.1.1a2 2 0 11-2.8-2.8l.1-.1a1.7 1.7 0 00-1.2-2.9H3a2 2 0 110-4h.1a1.7 1.7 0 001.2-2.9l-.1-.1a2 2 0 112.8-2.8l.1.1a1.7 1.7 0 002.9-1.2V3a2 2 0 114 0v.1a1.7 1.7 0 002.9 1.2l.1-.1a2 2 0 112.8 2.8l-.1.1a1.7 1.7 0 001.2 2.9H21a2 2 0 110 4h-.1a1.7 1.7 0 00-1.5 1z'],
        ],
    ];
    $tabs = [
        ['cse.dashboard', 'dashboard', 'M3 12l9-8 9 8M5 10v10h5v-6h4v6h5V10'],
        ['cse.review', 'review', 'M4 4v6h6M20 20v-6h-6M5 15a8 8 0 0014 3M19 9A8 8 0 005 6'],
        ['cse.bank', 'bank', 'M4 5a2 2 0 012-2h12v16H6a2 2 0 00-2 2zM4 19a2 2 0 012-2h12M9 7h6'],
        ['cse.jobs', 'jobs', 'M4 7h16v12H4zM9 7V5h6v2'],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ __('cse::ui.brand') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('cse-assets/icon.png') }}">
    <script>
        (function () {
            var theme = null;
            try { theme = localStorage.getItem('cse-theme'); } catch (error) {}
            if (theme !== 'light' && theme !== 'dark') {
                theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.dataset.theme = theme;
        })();
    </script>
    @auth('cse')
        <script>
            window.cseProgressUrl = @js(url('/cse/progress'));
            window.cseProgress = @js(auth('cse')->user()->progress()->pluck('data', 'key'));
            window.cseAttemptUrl = @js(route('cse.attempts'));
            window.cseStudy = @js($header);
        </script>
    @endauth
    @vite(['cse/resources/css/cse.css', 'cse/resources/js/cse.js'])
</head>
<body class="min-h-screen bg-canvas font-sans text-ink antialiased">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-surface focus:px-4 focus:py-2 focus:shadow-card">{{ __('cse::ui.skip') }}</a>

    @auth('cse')
    {{-- Full-width shell: a drawer on phones; on large screens the sidebar folds down to an icon rail. --}}
    <div
        x-data="{ sidebarOpen: false, collapsed: localStorage.getItem('cse-sidebar-collapsed') === '1' }"
        x-init="$watch('collapsed', value => localStorage.setItem('cse-sidebar-collapsed', value ? '1' : '0'))"
        x-bind:style="{ gridTemplateColumns: collapsed ? '4.5rem minmax(0, 1fr)' : '16rem minmax(0, 1fr)' }"
        style="grid-template-columns: 16rem minmax(0, 1fr)"
        class="min-h-screen transition-[grid-template-columns] duration-200 lg:grid"
    >
        <aside
            x-bind:class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col overflow-hidden border-e border-line bg-surface transition-transform duration-200 lg:sticky lg:top-0 lg:h-dvh lg:w-auto lg:translate-x-0"
        >
            <a href="{{ route('cse.dashboard') }}" title="{{ __('cse::ui.brand') }}" class="flex h-16 shrink-0 items-center gap-2.5 border-b border-line px-4" x-bind:class="collapsed && 'lg:justify-center lg:px-0'">
                <img src="{{ asset('cse-assets/mark.png') }}" alt="" class="size-9 shrink-0 rounded-lg" width="36" height="36">
                <span class="min-w-0 leading-tight" x-bind:class="collapsed && 'lg:hidden'">
                    <span class="block truncate text-base font-bold text-ink">{{ __('cse::ui.brand') }}</span>
                    <span class="block truncate text-xs text-ink-subtle">{{ __('cse::ui.tagline') }}</span>
                </span>
            </a>

            <nav id="cse-nav" aria-label="{{ __('cse::ui.nav.label') }}" class="flex-1 overflow-x-hidden overflow-y-auto px-3 py-4">
                @foreach ($navigation as $group => $items)
                    <p class="mb-1 mt-4 px-3 text-xs font-semibold uppercase tracking-wide whitespace-nowrap text-ink-subtle first:mt-0" x-bind:class="collapsed && 'lg:hidden'">{{ __("cse::ui.nav.groups.$group") }}</p>
                    @unless ($loop->first)
                        <div class="mx-3 mt-3 mb-2 hidden border-t border-line" x-bind:class="collapsed && 'lg:block'" aria-hidden="true"></div>
                    @endunless
                    <ul class="grid gap-0.5">
                        @foreach ($items as $item)
                            @php([$route, $label, $icon] = $item)
                            @php($params = $item[3] ?? [])
                            @php($active = request()->routeIs($route, preg_replace('/\.index$/', '', $route).'.*') && ($params === [] || request()->route('track') === $params[0]))
                            <li>
                                <a href="{{ route($route, $params) }}" title="{{ __("cse::ui.nav.$label") }}" @if ($active) aria-current="page" @endif
                                   x-bind:class="collapsed && 'lg:justify-center lg:px-0'"
                                   class="flex min-h-10 items-center gap-3 rounded-xl px-3 text-sm font-semibold transition-colors {{ $active ? 'bg-brand text-brand-ink' : 'text-ink-muted hover:bg-surface-muted hover:text-ink' }}">
                                    <svg class="size-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                                    <span class="whitespace-nowrap" x-bind:class="collapsed && 'lg:hidden'">{{ __("cse::ui.nav.$label") }}</span>
                                    @if (($item[4] ?? null) === 'due')
                                        <span x-show="$store.study.due > 0" x-text="$store.study.due" x-bind:class="collapsed && 'lg:hidden'"
                                              class="ms-auto rounded-full bg-accent px-1.5 text-xs font-bold tabular-nums text-on-accent">{{ $header['due'] ?: '' }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </nav>

            <form method="POST" action="{{ route('cse.logout') }}" class="border-t border-line p-3">
                @csrf
                <button type="submit" title="{{ __('cse::ui.auth.logout') }}" x-bind:class="collapsed && 'lg:justify-center lg:px-0'"
                        class="flex min-h-10 w-full cursor-pointer items-center gap-3 rounded-xl px-3 text-sm font-semibold text-ink-muted hover:bg-surface-muted hover:text-ink">
                    <svg class="size-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/></svg>
                    <span class="whitespace-nowrap" x-bind:class="collapsed && 'lg:hidden'">{{ __('cse::ui.auth.logout') }}</span>
                </button>
            </form>
        </aside>

        {{-- Fold / unfold arrow on the sidebar's edge (large screens). --}}
        <button type="button" x-on:click="collapsed = ! collapsed"
                x-bind:style="collapsed ? 'left: 3.625rem' : 'left: 15.125rem'"
                x-bind:aria-expanded="(! collapsed).toString()" aria-controls="cse-nav"
                class="fixed top-[1.125rem] z-50 hidden size-7 cursor-pointer place-items-center rounded-full border border-line bg-surface text-ink-muted shadow-card transition-[left] duration-200 hover:bg-surface-muted hover:text-ink lg:grid"
                style="left: 15.125rem">
            <svg class="size-4 transition-transform" x-bind:class="collapsed && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
            <span class="sr-only">{{ __('cse::ui.sidebar_toggle') }}</span>
        </button>

        <div x-show="sidebarOpen" x-cloak x-on:click="sidebarOpen = false" class="fixed inset-0 z-30 bg-black/40 lg:hidden"></div>

        <div class="flex min-w-0 flex-col">
            <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-line bg-surface/90 px-4 backdrop-blur sm:px-6">
                <button type="button" class="grid size-11 place-items-center rounded-xl text-ink-muted hover:bg-surface-muted lg:hidden"
                        x-on:click="sidebarOpen = true" x-bind:aria-expanded="sidebarOpen.toString()" aria-controls="cse-nav">
                    <span class="sr-only">{{ __('cse::ui.menu') }}</span>
                    <svg class="size-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
                </button>
                <a href="{{ route('cse.dashboard') }}" class="flex items-center gap-2 lg:hidden">
                    <img src="{{ asset('cse-assets/mark.png') }}" alt="" class="size-8 rounded-lg" width="32" height="32">
                    <span class="font-bold text-ink">{{ __('cse::ui.brand') }}</span>
                </a>
                @php($searchPages = collect($navigation)->flatten(1)->map(fn (array $item): array => ['title' => __("cse::ui.nav.{$item[1]}"), 'detail' => '', 'url' => route($item[0], $item[3] ?? [])])->values()->all())
                <div x-data="cseSearch({ url: @js(route('cse.search')), pages: @js($searchPages), pagesLabel: @js(__('cse::ui.search.pages')) })" class="contents">
                    <button type="button" x-on:click="show()" aria-haspopup="dialog"
                            class="ms-auto inline-flex h-10 cursor-pointer items-center gap-2 rounded-xl border border-line px-2.5 text-sm text-ink-subtle hover:bg-surface-muted hover:text-ink lg:ms-0 lg:w-72 lg:px-3 xl:w-96">
                        <svg class="size-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
                        <span class="sr-only lg:not-sr-only lg:flex-1 lg:text-start">{{ __('cse::ui.search.button') }}</span>
                        <kbd class="hidden rounded-md border border-line bg-surface-muted px-1.5 text-[11px] font-semibold lg:inline">Ctrl K</kbd>
                    </button>

                    <template x-teleport="body">
                        <div x-show="open" x-cloak x-on:keydown.escape.window="close()" class="fixed inset-0 z-50 flex items-start justify-center p-3 pt-[8vh] sm:p-6 sm:pt-[12vh]" role="dialog" aria-modal="true" aria-label="{{ __('cse::ui.search.button') }}">
                            <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" x-on:click="close()" x-transition.opacity></div>
                            <div class="relative flex max-h-[80vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl" x-transition>
                                <div class="flex items-center gap-3 border-b border-line px-4">
                                    <svg class="size-5 shrink-0 text-ink-subtle" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
                                    <input x-ref="input" x-model="term" type="search" autocomplete="off" spellcheck="false"
                                           x-on:keydown.down.prevent="move(1)" x-on:keydown.up.prevent="move(-1)" x-on:keydown.enter.prevent="go()"
                                           placeholder="{{ __('cse::ui.search.placeholder') }}" aria-label="{{ __('cse::ui.search.placeholder') }}"
                                           class="h-14 min-w-0 flex-1 bg-transparent text-base text-ink placeholder:text-ink-subtle focus:outline-none">
                                    <span x-show="loading" class="size-4 shrink-0 animate-spin rounded-full border-2 border-line border-t-accent" aria-hidden="true"></span>
                                    <button type="button" x-on:click="close()" class="rounded-md border border-line px-1.5 text-[11px] font-semibold text-ink-subtle">Esc</button>
                                </div>
                                <div class="overflow-y-auto overscroll-contain p-2" aria-live="polite">
                                    <template x-for="section in sections" :key="section.key">
                                        <section class="mb-2">
                                            <p class="px-3 pt-2 pb-1 text-xs font-semibold uppercase tracking-wide text-ink-subtle" x-text="section.label"></p>
                                            <ul>
                                                <template x-for="hit in section.hits" :key="hit.url">
                                                    <li>
                                                        <a x-bind:href="hit.url" x-on:mouseenter="active = indexOf(hit)" x-bind:data-active="(indexOf(hit) === active).toString()"
                                                           class="flex min-h-11 flex-col justify-center rounded-xl px-3 py-2"
                                                           x-bind:class="indexOf(hit) === active ? 'bg-brand text-brand-ink' : 'text-ink'">
                                                            <span class="line-clamp-1 text-sm font-semibold" x-text="hit.title"></span>
                                                            <span x-show="hit.detail" class="line-clamp-1 text-xs opacity-75" x-text="hit.detail"></span>
                                                        </a>
                                                    </li>
                                                </template>
                                            </ul>
                                        </section>
                                    </template>
                                    <p x-show="term.trim().length >= 2 && ! loading && sections.length === 0" class="px-3 py-8 text-center text-sm text-ink-muted"
                                       x-text="@js(__('cse::ui.search.empty', ['term' => '__TERM__'])).replace('__TERM__', term.trim())"></p>
                                </div>
                                <p class="hidden border-t border-line px-4 py-2 text-xs text-ink-subtle sm:block">{{ __('cse::ui.search.keys') }}</p>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="flex items-center gap-2 lg:ms-auto">
                    @if ($header['deadline'])
                        <a href="{{ $header['deadline']['url'] }}" title="{{ $header['deadline']['who'] }}: {{ $header['deadline']['what'] }}"
                           class="hidden h-10 max-w-72 items-center gap-2 rounded-xl border border-line px-3 text-sm hover:bg-surface-muted md:inline-flex">
                            <svg class="size-4 shrink-0 text-accent" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 8v4l3 2M12 3a9 9 0 100 18 9 9 0 000-18z"/></svg>
                            <span class="truncate font-semibold text-ink">{{ $header['deadline']['who'] }}</span>
                            <span class="shrink-0 font-bold tabular-nums text-accent-ink">{{ __('cse::ui.common.days_short', ['count' => (int) today()->diffInDays($header['deadline']['date'], false)]) }}</span>
                        </a>
                    @endif
                    <a href="{{ route('cse.dashboard') }}" class="inline-flex h-10 items-center gap-2 rounded-xl border border-line px-2.5 text-sm hover:bg-surface-muted" title="{{ __('cse::ui.today.goal') }}">
                        <span class="relative size-6" aria-hidden="true">
                            <svg viewBox="0 0 36 36" class="size-6 -rotate-90"><circle cx="18" cy="18" r="15" fill="none" stroke-width="5" class="stroke-surface-muted"/><circle cx="18" cy="18" r="15" fill="none" stroke-width="5" stroke-linecap="round" class="stroke-accent" stroke-dasharray="94.25" x-bind:stroke-dashoffset="94.25 * (1 - $store.study.percent / 100)" stroke-dashoffset="{{ 94.25 * (1 - min(1, $header['today'] / $header['goal'])) }}"/></svg>
                        </span>
                        <span class="font-semibold tabular-nums text-ink"><span x-text="$store.study.today">{{ $header['today'] }}</span><span class="hidden text-ink-subtle sm:inline">/{{ $header['goal'] }}</span></span>
                        <span class="sr-only">{{ __('cse::ui.today.goal') }}</span>
                    </a>
                    @if ($header['streak'] > 0)
                        <span class="hidden h-10 items-center gap-1 rounded-xl border border-line px-2.5 text-sm font-semibold tabular-nums text-ink sm:inline-flex" title="{{ __('cse::ui.today.streak') }}">
                            <svg class="size-4 text-accent" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2c1 3.5 5 5.5 5 10a5 5 0 01-10 0c0-2 1-3.5 2-4.5 0 2 1 3 2 3 0-3-1-5.5 1-8.5z"/></svg>
                            {{ $header['streak'] }}
                            <span class="sr-only">{{ __('cse::ui.today.streak') }}</span>
                        </span>
                    @endif
                    @include('cse::components.partials.header-controls')
                </div>
            </header>

            <main id="main" class="min-w-0 flex-1 px-4 pt-6 pb-24 sm:px-6 sm:pt-8 lg:pb-8 2xl:px-10">
                {{ $slot }}
            </main>

            <footer class="hidden border-t border-line px-4 py-5 text-sm text-ink-subtle sm:px-6 lg:block 2xl:px-10">
                <p>{{ __('cse::ui.footer_note') }} · © {{ date('Y') }} {{ __('cse::ui.brand') }}</p>
            </footer>

            {{-- Phones: the four most used places, one thumb away. --}}
            <nav aria-label="{{ __('cse::ui.nav.quick') }}" class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-5 border-t border-line bg-surface/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:hidden">
                @foreach ($tabs as [$route, $label, $icon])
                    @php($active = request()->routeIs($route, $route.'.*'))
                    <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
                       class="relative flex min-h-14 flex-col items-center justify-center gap-0.5 text-[11px] font-semibold {{ $active ? 'text-accent-ink' : 'text-ink-muted' }}">
                        <svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                        {{ __("cse::ui.nav.$label") }}
                        @if ($route === 'cse.review')
                            <span x-show="$store.study.due > 0" x-text="$store.study.due" class="absolute top-1.5 left-1/2 ms-2 rounded-full bg-accent px-1 text-[10px] font-bold text-on-accent">{{ $header['due'] ?: '' }}</span>
                        @endif
                    </a>
                @endforeach
                <button type="button" x-on:click="sidebarOpen = true" class="flex min-h-14 cursor-pointer flex-col items-center justify-center gap-0.5 text-[11px] font-semibold text-ink-muted">
                    <svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                    {{ __('cse::ui.menu') }}
                </button>
            </nav>
        </div>
    </div>
    @else
    <header class="border-b border-line bg-surface/90">
        <div class="flex h-16 items-center gap-3 px-4 sm:px-6">
            <a href="{{ route('cse.login') }}" class="flex items-center gap-2.5">
                <img src="{{ asset('cse-assets/mark.png') }}" alt="" class="size-9 rounded-lg" width="36" height="36">
                <span class="font-bold text-ink">{{ __('cse::ui.brand') }}</span>
            </a>
            <div class="ms-auto flex items-center gap-2">
                @include('cse::components.partials.header-controls')
            </div>
        </div>
    </header>
    <main id="main" class="px-4 py-10 sm:px-6">
        {{ $slot }}
    </main>
    @endauth
</body>
</html>
