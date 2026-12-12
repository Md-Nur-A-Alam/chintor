{{--
    CSE Pathway layout: its own header, sidebar and footer. Nothing here links
    to Chintor, and the site asks search engines not to index it.
--}}
@props(['title' => null])
@php
    $navigation = [
        'overview' => [['cse.dashboard', 'dashboard', 'M3 12l9-8 9 8M5 10v10h5v-6h4v6h5V10']],
        'lecturer' => [
            ['cse.jobs', 'jobs', 'M4 7h16v12H4zM9 7V5h6v2'],
            ['cse.universities', 'universities', 'M3 10l9-6 9 6M5 10v8M9 10v8M15 10v8M19 10v8M3 20h18'],
        ],
        'prepare' => [
            ['cse.planner', 'planner', 'M4 6h16v14H4zM4 10h16M8 3v5M16 3v5'],
            ['cse.topics', 'topics', 'M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01'],
            ['cse.prep', 'prep_lecturer', 'M12 3l2.5 5 5.5.8-4 3.9.9 5.5L12 15.6 7.1 18.2 8 12.7 4 8.8l5.5-.8z', ['lecturer']],
            ['cse.notes', 'notes', 'M6 3h9l4 4v14H6zM14 3v5h5M9 13h6M9 17h6'],
            ['cse.materials', 'materials', 'M12 3v12m0 0l-4-4m4 4l4-4M5 20h14'],
        ],
        'higher' => [
            ['cse.masters', 'masters', 'M2 9l10-5 10 5-10 5zM6 11v5c3 2 9 2 12 0v-5'],
            ['cse.prep', 'prep_masters', 'M12 3l2.5 5 5.5.8-4 3.9.9 5.5L12 15.6 7.1 18.2 8 12.7 4 8.8l5.5-.8z', ['masters']],
        ],
        'practice' => [
            ['cse.learn', 'learn', 'M3 6l9-3 9 3-9 3zM7 9v6c2 2 8 2 10 0V9M21 6v6'],
            ['cse.bank', 'bank', 'M4 5a2 2 0 012-2h12v16H6a2 2 0 00-2 2zM4 19a2 2 0 012-2h12M9 7h6'],
            ['cse.archive', 'archive', 'M4 7h16v13H4zM3 4h18v3H3zM10 12h4'],
        ],
    ];
    $otherLocale = app()->getLocale() === 'bn' ? 'en' : 'bn';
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
        </script>
    @endauth
    @vite(['cse/resources/css/cse.css', 'cse/resources/js/cse.js'])
</head>
<body class="min-h-screen bg-canvas font-sans text-ink antialiased" x-data="{ menuOpen: false }">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-surface focus:px-4 focus:py-2 focus:shadow-card">{{ __('cse::ui.skip') }}</a>

    <header class="sticky top-0 z-30 border-b border-line bg-surface/90 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-7xl items-center gap-3 px-4 sm:px-6">
            <button type="button" class="grid size-11 place-items-center rounded-xl text-ink-muted hover:bg-surface-muted lg:hidden {{ auth('cse')->check() ? '' : 'hidden' }}"
                    x-on:click="menuOpen = ! menuOpen" x-bind:aria-expanded="menuOpen" aria-controls="cse-nav">
                <span class="sr-only">{{ __('cse::ui.menu') }}</span>
                <svg class="size-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>

            <a href="{{ route('cse.dashboard') }}" class="flex items-center gap-2.5">
                <img src="{{ asset('cse-assets/mark.png') }}" alt="" class="size-9 rounded-lg" width="36" height="36">
                <span class="leading-tight">
                    <span class="block text-base font-bold text-ink">{{ __('cse::ui.brand') }}</span>
                    <span class="block text-xs text-ink-subtle">{{ __('cse::ui.tagline') }}</span>
                </span>
            </a>

            <div class="ms-auto flex items-center gap-2">
                @auth('cse')
                    <form method="POST" action="{{ route('cse.logout') }}">
                        @csrf
                        <button type="submit" class="inline-flex h-10 items-center rounded-xl border border-line px-3 text-sm font-semibold text-ink-muted hover:bg-surface-muted">{{ __('cse::ui.auth.logout') }}</button>
                    </form>
                @endauth
                <a href="{{ route('cse.language', $otherLocale) }}" class="inline-flex h-10 items-center rounded-xl border border-line px-3 text-sm font-semibold text-ink-muted hover:bg-surface-muted" aria-label="{{ __('cse::ui.language_label') }}">
                    {{ __('cse::ui.language') }}
                </a>
                <button type="button" x-data="cseTheme" x-on:click="toggle()" class="grid size-10 place-items-center rounded-xl border border-line text-ink-muted hover:bg-surface-muted">
                    <span class="sr-only">{{ __('cse::ui.theme') }}</span>
                    <svg class="size-5 dark:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12.8A9 9 0 1111.2 3a7 7 0 009.8 9.8z"/></svg>
                    <svg class="hidden size-5 dark:block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path stroke-linecap="round" d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                </button>
            </div>
        </div>
    </header>

    <div class="mx-auto flex max-w-7xl gap-6 px-4 sm:px-6">
        @auth('cse')
        <nav id="cse-nav" aria-label="{{ __('cse::ui.nav.label') }}"
             class="fixed inset-y-16 left-0 z-20 w-64 shrink-0 overflow-y-auto border-e border-line bg-surface p-4 lg:static lg:block lg:border-0 lg:bg-transparent lg:px-0 lg:py-6"
             x-bind:class="menuOpen ? 'block' : 'hidden lg:block'">
            @foreach ($navigation as $group => $items)
                <p class="mb-1 mt-4 px-3 text-xs font-semibold uppercase tracking-wide text-ink-subtle first:mt-0">{{ __("cse::ui.nav.groups.$group") }}</p>
                <ul class="space-y-1">
                    @foreach ($items as $item)
                        @php([$route, $label, $icon] = $item)
                        @php($params = $item[3] ?? [])
                        @php($active = request()->routeIs($route, $route.'.*') && ($params === [] || request()->route('track') === $params[0]))
                        <li>
                            <a href="{{ route($route, $params) }}" @if ($active) aria-current="page" @endif
                               class="flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-semibold transition-colors {{ $active ? 'bg-brand text-brand-ink' : 'text-ink-muted hover:bg-surface-muted hover:text-ink' }}">
                                <svg class="size-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                                {{ __("cse::ui.nav.$label") }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </nav>
        @endauth

        <main id="main" class="min-w-0 flex-1 py-6 sm:py-8">
            {{ $slot }}
        </main>
    </div>

    <footer class="border-t border-line">
        <div class="mx-auto max-w-7xl px-4 py-6 text-sm text-ink-subtle sm:px-6">
            <p>{{ __('cse::ui.footer_note') }}</p>
            <p class="mt-2">© {{ date('Y') }} {{ __('cse::ui.brand') }}</p>
        </div>
    </footer>
</body>
</html>
