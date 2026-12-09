@use('App\Support\Localization')

@props([
    'active',
])

{{--
    Frame for every Math Olympiad guide page: a floating glass sidebar on
    wide screens (expandable, or collapsed to an icon rail whose items open
    a flyout), a scrollable pill bar on small screens, and the page itself.

    The sidebar floats in the page's left margin; when the margin is too
    narrow the page is pushed right by just enough (see .olympiad-main in
    app.css). The collapsed/expanded choice is remembered per browser and
    applied before first paint, so nothing jumps.
--}}
@php
    $route = fn (string $name, array $parameters = []): string => Localization::route($name, $parameters);

    $items = [
        'start' => ['icon' => 'compass', 'url' => $route('olympiad.index'), 'children' => [
            'how' => $route('olympiad.index').'#how',
            'guide' => $route('olympiad.index').'#guide',
            'summary' => $route('olympiad.index').'#summary',
            'areas' => $route('olympiad.index').'#areas',
            'latest' => $route('olympiad.index').'#latest',
        ]],
        'questions' => ['icon' => 'search', 'url' => $route('olympiad.questions'), 'children' => [
            'list' => $route('olympiad.questions'),
            'stats' => $route('olympiad.questions', ['view' => 'stats']),
        ]],
        'topics' => ['icon' => 'map', 'url' => $route('olympiad.topic-map'), 'children' => [
            'primary' => $route('olympiad.topic-map', ['category' => 'primary']),
            'junior' => $route('olympiad.topic-map', ['category' => 'junior']),
        ]],
        'path' => ['icon' => 'route', 'url' => $route('olympiad.path'), 'children' => [
            'primary' => $route('olympiad.path', ['category' => 'primary']),
            'junior' => $route('olympiad.path', ['category' => 'junior']),
        ]],
        'report' => ['icon' => 'chart', 'url' => $route('olympiad.report'), 'children' => [
            'report_areas' => $route('olympiad.report').'#areas',
            'slots' => $route('olympiad.report').'#slots',
            'ranking' => $route('olympiad.report').'#ranking',
            'coverage' => $route('olympiad.report').'#coverage',
            'method' => $route('olympiad.report').'#method',
            'analysis' => $route('olympiad.analysis'),
        ]],
        'roadmap' => ['icon' => 'flag', 'url' => $route('olympiad.roadmap'), 'children' => [
            'phases' => $route('olympiad.roadmap').'#phases',
            'weeks' => $route('olympiad.roadmap').'#weeks',
            'mocks' => $route('olympiad.roadmap').'#mocks',
            'rhythm' => $route('olympiad.roadmap').'#rhythm',
        ]],
    ];

    $childClasses = 'relative flex min-h-9 items-center rounded-xl py-1.5 pr-3 pl-4 text-sm transition before:absolute before:top-1/2 before:-left-[0.8rem] before:h-px before:w-3 before:bg-line-strong';
@endphp

<script>
    (function () {
        try {
            var saved = localStorage.getItem('chintor-olympiad-nav');
            var collapsed = saved ? saved === 'collapsed' : window.innerWidth < 1440;
            document.documentElement.dataset.olympiadNav = collapsed ? 'collapsed' : 'expanded';
        } catch (e) {}
    })();
</script>

<div class="olympiad-shell relative" x-data="olympiadNav">
    {{-- Wide screens: the floating glass sidebar --}}
    <div class="pointer-events-none absolute inset-y-0 left-4 z-30 hidden py-6 lg:block">
        <aside
            aria-label="{{ __('olympiad.nav.label') }}"
            class="olympiad-rail glass-panel pointer-events-auto sticky top-[6.5rem] flex max-h-[calc(100dvh-8rem)] flex-col rounded-[1.75rem] p-3 transition-[width] duration-300 ease-out"
        >
            <button
                type="button"
                x-on:click="toggle()"
                x-bind:aria-label="collapsed ? @js(__('olympiad.nav.expand')) : @js(__('olympiad.nav.collapse'))"
                x-bind:aria-expanded="(! collapsed).toString()"
                class="absolute top-9 -right-3.5 z-10 grid size-7 cursor-pointer place-items-center rounded-full bg-surface-raised text-ink-muted shadow-card ring-1 ring-line transition hover:text-ink focus-visible:ring-2 focus-visible:ring-focus"
            >
                <x-icon name="chevron-left" class="size-4 transition-transform duration-300 rail-collapsed:rotate-180" />
            </button>

            {{-- Title --}}
            <a href="{{ $items['start']['url'] }}" class="flex items-center gap-3 rounded-2xl p-1.5 hover:bg-ink/5">
                <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-coral-500 to-coral-700 text-white shadow-glow">
                    <x-icon name="target" class="size-5" />
                </span>
                <span class="rail-collapsed:hidden min-w-0">
                    <span class="block text-[0.7rem] font-semibold tracking-wide text-ink-subtle uppercase">{{ __('olympiad.nav.subtitle') }}</span>
                    <span class="block truncate font-bold text-ink">{{ __('olympiad.nav.title') }}</span>
                </span>
            </a>

            <p class="rail-collapsed:hidden mt-5 mb-1.5 px-2 text-[0.7rem] font-semibold tracking-wider text-ink-subtle uppercase">{{ __('olympiad.nav.section') }}</p>
            <div aria-hidden="true" class="mx-auto mt-5 mb-2 hidden h-px w-8 rail-collapsed:block bg-line-strong"></div>

            <nav class="-mx-1 min-h-0 flex-1 overflow-y-auto px-1 rail-collapsed:overflow-visible">
                <ul class="grid gap-1">
                    @foreach ($items as $key => $item)
                        @php($isActive = $key === $active)
                        <li
                            class="relative"
                            x-data="{ group: @js($isActive) }"
                            x-on:mouseenter="hover(@js($key))"
                            x-on:mouseleave="leave(@js($key))"
                            x-on:focusin="hover(@js($key))"
                            x-on:focusout="if (! $el.contains($event.relatedTarget)) leave(@js($key))"
                        >
                            <div @class([
                                'group flex items-center rounded-2xl transition',
                                'bg-ink/[0.06] ring-1 ring-line dark:bg-white/[0.07]' => $isActive,
                                'hover:bg-ink/[0.04] dark:hover:bg-white/[0.04]' => ! $isActive,
                            ])>
                                <a
                                    href="{{ $item['url'] }}"
                                    @if ($isActive) aria-current="page" @endif
                                    class="flex min-h-12 min-w-0 flex-1 items-center gap-3 rounded-2xl px-2 py-1.5"
                                >
                                    <span @class([
                                        'grid size-9 shrink-0 place-items-center rounded-xl transition',
                                        'bg-accent text-on-accent shadow-glow' => $isActive,
                                        'text-ink-muted group-hover:text-ink' => ! $isActive,
                                    ])>
                                        <x-icon :name="$item['icon']" class="size-[1.15rem]" />
                                    </span>
                                    <span class="rail-collapsed:hidden min-w-0">
                                        <span @class(['block truncate text-sm font-semibold', 'text-ink' => $isActive, 'text-ink-muted group-hover:text-ink' => ! $isActive])>{{ __("olympiad.nav.items.{$key}.name") }}</span>
                                        <span class="block truncate text-xs text-ink-subtle">{{ __("olympiad.nav.items.{$key}.hint") }}</span>
                                    </span>
                                </a>
                                <button
                                    type="button"
                                    x-on:click="group = ! group"
                                    x-bind:aria-expanded="group.toString()"
                                    aria-label="{{ __('olympiad.nav.toggle_group', ['name' => __("olympiad.nav.items.{$key}.name")]) }}"
                                    class="mr-1 grid rail-collapsed:hidden size-8 shrink-0 cursor-pointer place-items-center rounded-lg text-ink-subtle transition hover:bg-ink/5 hover:text-ink"
                                >
                                    <x-icon name="chevron-down" class="size-4 transition-transform duration-200" x-bind:class="group && 'rotate-180'" />
                                </button>
                            </div>

                            {{-- Expanded: the tree of sections --}}
                            <ul
                                x-show="group && ! collapsed"
                                x-transition.opacity.duration.150ms
                                @if (! $isActive) x-cloak @endif
                                class="relative mt-1 mb-1 ml-[1.6rem] grid gap-0.5 border-l border-line-strong pl-3"
                            >
                                @foreach ($item['children'] as $child => $url)
                                    <li>
                                        <a
                                            href="{{ $url }}"
                                            data-olympiad-link
                                            x-bind:class="isCurrent(@js($url)) ? 'bg-ink/[0.06] font-semibold text-ink dark:bg-white/[0.07]' : 'text-ink-muted hover:text-ink'"
                                            @class([$childClasses, 'text-ink-muted'])
                                        >{{ __("olympiad.nav.children.{$child}") }}</a>
                                    </li>
                                @endforeach
                            </ul>

                            {{-- Collapsed: a flyout with the name and sections --}}
                            <div
                                x-show="collapsed && flyout === @js($key)"
                                x-transition:enter="transition duration-150 ease-out"
                                x-transition:enter-start="-translate-x-1 opacity-0"
                                x-transition:leave="transition duration-100 ease-in"
                                x-transition:leave-end="opacity-0"
                                x-cloak
                                class="absolute top-0 left-full z-20 pl-4"
                            >
                                <div class="glass-panel w-60 rounded-2xl p-2">
                                    <a href="{{ $item['url'] }}" class="block rounded-xl px-3 py-2 hover:bg-ink/5">
                                        <span class="block text-sm font-bold text-ink">{{ __("olympiad.nav.items.{$key}.name") }}</span>
                                        <span class="block text-xs text-ink-subtle">{{ __("olympiad.nav.items.{$key}.hint") }}</span>
                                    </a>
                                    <ul class="mt-1 ml-4 grid gap-0.5 border-l border-line-strong pl-3">
                                        @foreach ($item['children'] as $child => $url)
                                            <li>
                                                <a
                                                    href="{{ $url }}"
                                                    x-bind:class="isCurrent(@js($url)) ? 'bg-ink/[0.06] font-semibold text-ink dark:bg-white/[0.07]' : 'text-ink-muted hover:text-ink'"
                                                    @class([$childClasses, 'text-ink-muted'])
                                                >{{ __("olympiad.nav.children.{$child}") }}</a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </nav>

            @if ($siteFeatures->enabled('books'))
                {{-- Call to action --}}
                <div class="rail-collapsed:hidden mt-3 rounded-2xl bg-gradient-to-br from-teal-800 to-teal-950 p-4 text-center text-white ring-1 ring-white/10">
                    <p class="font-bold">{{ __('olympiad.nav.cta_title') }}</p>
                    <p class="mt-1 text-xs leading-relaxed text-white/75">{{ __('olympiad.nav.cta_body') }}</p>
                    <a href="{{ $route('books.index') }}" class="mt-3 inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-xl bg-accent px-3 text-sm font-semibold text-on-accent shadow-glow transition hover:bg-accent-hover">
                        <x-icon name="book" class="size-4" /> {{ __('olympiad.nav.cta_button') }}
                    </a>
                </div>
                <a href="{{ $route('books.index') }}" aria-label="{{ __('olympiad.nav.cta_button') }}" class="mx-auto mt-3 hidden size-11 rail-collapsed:grid place-items-center rounded-2xl bg-accent text-on-accent shadow-glow transition hover:bg-accent-hover">
                    <x-icon name="book" class="size-5" />
                </a>
            @endif
        </aside>
    </div>

    {{-- Small screens: a sticky row of pills --}}
    <nav aria-label="{{ __('olympiad.nav.label') }}" class="glass-bar sticky top-16 z-30 border-b border-line lg:hidden">
        <ul class="container-page flex gap-2 overflow-x-auto py-2.5 [scrollbar-width:none]">
            @foreach ($items as $key => $item)
                <li class="shrink-0">
                    <a
                        href="{{ $item['url'] }}"
                        @if ($key === $active) aria-current="page" @endif
                        @class([
                            'inline-flex min-h-10 items-center gap-2 rounded-full px-3.5 text-sm font-semibold whitespace-nowrap transition',
                            'bg-accent text-on-accent shadow-glow' => $key === $active,
                            'bg-surface text-ink-muted ring-1 ring-line hover:text-ink' => $key !== $active,
                        ])
                    >
                        <x-icon :name="$item['icon']" class="size-4" /> {{ __("olympiad.nav.items.{$key}.name") }}
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    <div class="olympiad-main">
        {{ $slot }}
    </div>
</div>
