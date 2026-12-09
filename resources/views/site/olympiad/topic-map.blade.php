@use('App\Support\Localization')
@use('App\Support\OlympiadGuide')

{{--
    Topic map: every study topic of a category in three tiers, with how
    often it came up, what to learn and recent examples. Filters (category,
    several tiers, several areas, text) and ticks run in the browser; ticks
    are kept in localStorage.
--}}
@php
    $english = app()->getLocale() === 'en';
    $areaNames = collect($domains)->map(fn (array $list): array => collect($list)->map(fn (array $domain): array => ['name' => $domain[$english ? 1 : 0], 'symbol' => $domain[2]])->all())->all();
    $must = OlympiadGuide::stats()['must'] ?? [];
    $tierStyles = [
        'must' => 'bg-accent text-on-accent',
        'should' => 'bg-brand text-brand-ink',
        'good' => 'bg-amber-400 text-amber-950',
    ];
    $tierBars = ['must' => 'bg-accent', 'should' => 'bg-brand', 'good' => 'bg-amber-400'];
@endphp

<x-layouts.app :title="__('olympiad.topic_map.title')" :description="__('olympiad.topic_map.subtitle')">
    <x-site.olympiad-shell active="topics">
        <x-site.page-hero :eyebrow="__('site.olympiad.title')" :title="__('olympiad.topic_map.title')" :subtitle="__('olympiad.topic_map.subtitle')">
            <div class="mt-6 grid max-w-4xl gap-3 sm:grid-cols-3">
                @foreach (OlympiadGuide::TIERS as $tier)
                    <div class="rounded-2xl bg-surface/80 p-4 ring-1 ring-line backdrop-blur">
                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold {{ $tierStyles[$tier] }}">{{ __("olympiad.tiers.{$tier}.name") }}</span>
                        <p class="mt-2 text-sm leading-relaxed text-ink-muted">{{ __("olympiad.tiers.{$tier}.body") }}</p>
                    </div>
                @endforeach
            </div>
        </x-site.page-hero>

        <div
            class="container-page py-10 lg:py-14"
            x-data="olympiadTopics(@js([
                'cards' => $cards,
                'category' => $category,
                'locale' => app()->getLocale(),
                'questionsUrl' => Localization::route('olympiad.questions'),
            ]))"
        >
            {{-- Controls --}}
            <div class="glass-panel z-20 grid gap-4 rounded-[1.5rem] p-4 lg:sticky lg:top-24">
                <div class="flex flex-wrap items-center gap-3">
                    <div role="group" aria-label="{{ __('olympiad.bank.categories') }}" class="inline-flex rounded-full bg-surface-muted p-1 ring-1 ring-line">
                        @foreach (OlympiadGuide::CATEGORIES as $value)
                            <button type="button" x-on:click="setCategory(@js($value))" x-bind:aria-pressed="(category === @js($value)).toString()" x-bind:class="category === @js($value) ? 'bg-brand text-brand-ink shadow-card' : 'text-ink-muted hover:text-ink'" class="inline-flex min-h-10 cursor-pointer items-center rounded-full px-4 text-sm font-semibold transition">
                                {{ __("olympiad.categories.{$value}") }}
                            </button>
                        @endforeach
                    </div>
                    <label class="relative min-w-[14rem] flex-1">
                        <span class="sr-only">{{ __('olympiad.topic_map.search') }}</span>
                        <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-subtle" />
                        <input type="search" x-model.debounce.150ms="q" placeholder="{{ __('olympiad.topic_map.search_placeholder') }}" class="h-11 w-full rounded-full bg-surface pr-4 pl-9 text-ink ring-1 ring-line-strong ring-inset focus:ring-2 focus:ring-focus">
                    </label>
                </div>
                <div class="flex flex-wrap items-center gap-x-5 gap-y-3">
                    <div role="group" aria-label="{{ __('olympiad.topic_map.tier') }}" class="flex flex-wrap items-center gap-1.5">
                        <span class="mr-1 text-xs font-semibold text-ink-subtle">{{ __('olympiad.topic_map.tier') }}</span>
                        @foreach (OlympiadGuide::TIERS as $tier)
                            <button type="button" x-on:click="toggleIn('tiers', @js($tier))" x-bind:aria-pressed="tiers.includes(@js($tier)).toString()" x-bind:class="tiers.includes(@js($tier)) ? @js($tierStyles[$tier].' ring-transparent') : 'bg-surface text-ink-muted ring-line hover:text-ink'" class="inline-flex min-h-9 cursor-pointer items-center gap-1.5 rounded-full px-3 text-sm font-semibold ring-1 transition">
                                <span class="size-2 rounded-full {{ $tierBars[$tier] }}" aria-hidden="true"></span>{{ __("olympiad.tiers.{$tier}.name") }}
                            </button>
                        @endforeach
                    </div>
                    <div role="group" aria-label="{{ __('olympiad.topic_map.area') }}" class="flex flex-wrap items-center gap-1.5">
                        <span class="mr-1 text-xs font-semibold text-ink-subtle">{{ __('olympiad.topic_map.area') }}</span>
                        @foreach ($areaNames as $categoryKey => $areas)
                            @foreach ($areas as $area => $info)
                                <button type="button" x-show="category === @js($categoryKey)" @if ($categoryKey !== $category) x-cloak @endif x-on:click="toggleIn('areas', @js($area))" x-bind:aria-pressed="areas.includes(@js($area)).toString()" x-bind:class="areas.includes(@js($area)) ? 'bg-brand text-brand-ink ring-brand' : 'bg-surface text-ink-muted ring-line hover:text-ink'" class="inline-flex min-h-9 cursor-pointer items-center gap-1.5 rounded-full px-3 text-sm font-semibold ring-1 transition">
                                    <span class="font-mono text-xs opacity-70" aria-hidden="true">{{ $info['symbol'] }}</span>{{ $info['name'] }}
                                </button>
                            @endforeach
                        @endforeach
                    </div>
                    <div class="ml-auto flex flex-wrap items-center gap-3">
                        <label class="flex items-center gap-2 text-sm text-ink-muted">
                            <span class="font-semibold">{{ __('olympiad.topic_map.sort') }}</span>
                            <select x-model="sort" class="h-9 rounded-full bg-surface px-3 text-sm text-ink ring-1 ring-line-strong ring-inset">
                                <option value="order">{{ __('olympiad.topic_map.sort_order') }}</option>
                                <option value="freq">{{ __('olympiad.topic_map.sort_freq') }}</option>
                            </select>
                        </label>
                        <label class="flex items-center gap-2 text-sm text-ink-muted">
                            <input type="checkbox" x-model="hideDone" class="size-4 accent-[var(--accent)]"> {{ __('olympiad.topic_map.hide_done') }}
                        </label>
                    </div>
                </div>
            </div>

            <div class="mt-8 grid gap-8 lg:grid-cols-[minmax(0,1fr)_17rem]">
                {{-- Cards --}}
                <div class="min-w-0">
                    <p class="mb-4 text-sm font-semibold text-ink-muted" aria-live="polite" x-text="@js(__('olympiad.topic_map.count')).replace(':shown', digits(visible.length)).replace(':total', digits(all.length))"></p>

                    <div class="grid gap-4 md:grid-cols-2">
                        <template x-for="card in visible" x-bind:key="card.id">
                            <article class="flex flex-col rounded-[1.5rem] bg-surface p-5 shadow-card ring-1 ring-line transition" x-bind:class="done[card.id] && 'ring-brand/40'">
                                <header class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="flex flex-wrap items-center gap-1.5 text-xs font-semibold">
                                            @foreach (OlympiadGuide::TIERS as $tier)
                                                <span x-show="card.tier === @js($tier)" class="rounded-full px-2.5 py-0.5 {{ $tierStyles[$tier] }}">{{ __("olympiad.tiers.{$tier}.name") }}</span>
                                            @endforeach
                                            <span class="text-ink-subtle" x-text="@js(__('olympiad.topic_map.class')).replace(':cls', card.cls)"></span>
                                        </p>
                                        <h3 class="mt-2 text-lg leading-snug font-bold text-ink" x-text="card.name"></h3>
                                    </div>
                                    <button
                                        type="button"
                                        x-on:click="toggleDone(card.id)"
                                        x-bind:aria-pressed="(!! done[card.id]).toString()"
                                        x-bind:aria-label="@js(__('olympiad.topic_map.mark_done')).replace(':name', card.name)"
                                        x-bind:class="done[card.id] ? 'bg-brand text-brand-ink ring-brand' : 'bg-surface text-ink-subtle ring-line-strong hover:text-ink'"
                                        class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-xl ring-1 transition"
                                    >
                                        <x-icon name="check" class="size-5" />
                                    </button>
                                </header>

                                <dl class="mt-4 grid grid-cols-3 gap-2 rounded-2xl bg-surface-muted p-3 text-center" x-show="card.share !== null">
                                    <div>
                                        <dt class="text-[0.7rem] leading-tight text-ink-subtle">{{ __('olympiad.topic_map.share') }}</dt>
                                        <dd class="mt-0.5 font-bold text-ink tabular-nums" x-text="pct(card.share)"></dd>
                                    </div>
                                    <div>
                                        <dt class="text-[0.7rem] leading-tight text-ink-subtle">{{ __('olympiad.topic_map.presence') }}</dt>
                                        <dd class="mt-0.5 font-bold text-ink tabular-nums" x-text="pct(card.presence)"></dd>
                                    </div>
                                    <div>
                                        <dt class="text-[0.7rem] leading-tight text-ink-subtle">{{ __('olympiad.topic_map.national') }}</dt>
                                        <dd class="mt-0.5 font-bold text-ink tabular-nums" x-text="@js(__('olympiad.topic_map.national_count')).replace(':count', digits(card.national ?? 0))"></dd>
                                    </div>
                                </dl>
                                <p class="mt-4 rounded-2xl bg-surface-muted p-3 text-xs text-ink-subtle" x-show="card.share === null">{{ __('olympiad.topic_map.not_counted') }}</p>

                                <div class="mt-4 flex-1">
                                    <p class="text-xs font-bold tracking-wide text-ink-subtle">{{ __('olympiad.topic_map.learn') }}</p>
                                    <ul class="mt-2 grid gap-1.5 text-sm leading-relaxed text-ink-muted">
                                        <template x-for="point in card.points" x-bind:key="point">
                                            <li class="flex gap-2"><span class="mt-2 size-1.5 shrink-0 rounded-full bg-accent" aria-hidden="true"></span><span x-text="point"></span></li>
                                        </template>
                                    </ul>
                                    <details class="mt-3 text-sm" x-show="card.evidence.length">
                                        <summary class="cursor-pointer font-semibold text-ink-muted hover:text-ink">{{ __('olympiad.topic_map.evidence') }}</summary>
                                        <ul class="mt-2 grid gap-1 border-l-2 border-accent/40 pl-3 text-ink-muted">
                                            <template x-for="line in card.evidence" x-bind:key="line"><li x-text="line"></li></template>
                                        </ul>
                                    </details>
                                    <p class="mt-3 rounded-xl bg-amber-400/10 px-3 py-2 text-xs text-ink-muted ring-1 ring-amber-400/30" x-show="card.moved" x-text="card.moved"></p>
                                </div>

                                <footer class="mt-4 flex items-center justify-between gap-3 border-t border-line pt-3">
                                    @foreach (OlympiadGuide::BANDS as $band)
                                        <span x-show="card.band === @js($band)" class="text-xs font-semibold text-ink-subtle">{{ __("olympiad.bands.{$band}") }}</span>
                                    @endforeach
                                    <span x-show="! card.band"></span>
                                    <a x-show="card.concepts.length" x-bind:href="questionsLink(card)" class="inline-flex items-center gap-1.5 text-sm font-semibold text-accent-ink hover:underline">
                                        {{ __('olympiad.topic_map.questions') }} <x-icon name="arrow-right" class="size-4" />
                                    </a>
                                </footer>
                            </article>
                        </template>
                    </div>

                    <p x-show="visible.length === 0" x-cloak class="rounded-[1.5rem] bg-surface p-10 text-center text-ink-muted ring-1 ring-line">{{ __('olympiad.topic_map.empty') }}</p>
                </div>

                {{-- Progress --}}
                <aside class="lg:sticky lg:top-60 lg:self-start">
                    <div class="rounded-[1.5rem] bg-surface p-5 shadow-card ring-1 ring-line">
                        <h2 class="font-bold text-ink">{{ __('olympiad.topic_map.progress') }}</h2>
                        <p class="mt-0.5 text-xs text-ink-subtle">{{ __('olympiad.topic_map.progress_note') }}</p>
                        <ul class="mt-4 grid gap-3">
                            @foreach (OlympiadGuide::TIERS as $tier)
                                <li>
                                    <div class="flex items-center justify-between text-sm">
                                        <span class="font-semibold text-ink">{{ __("olympiad.tiers.{$tier}.name") }}</span>
                                        <span class="text-ink-muted tabular-nums" x-text="digits(progress(@js($tier)).finished) + '/' + digits(progress(@js($tier)).total)"></span>
                                    </div>
                                    <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-surface-muted">
                                        <div class="h-full rounded-full transition-[width] duration-500 {{ $tierBars[$tier] }}" x-bind:style="`width: ${progress(@js($tier)).share * 100}%`"></div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                        <button type="button" x-on:click="clearDone()" class="mt-4 cursor-pointer text-sm font-semibold text-ink-muted hover:text-ink">{{ __('olympiad.topic_map.clear') }}</button>
                    </div>

                    @foreach (OlympiadGuide::CATEGORIES as $categoryKey)
                        @if (isset($must[$categoryKey]))
                            <p x-show="category === @js($categoryKey)" @if ($categoryKey !== $category) x-cloak @endif class="mt-4 rounded-[1.25rem] bg-accent-soft p-4 text-sm leading-relaxed text-ink">
                                {{ __('olympiad.topic_map.must_insight', ['all' => Localization::digits(round($must[$categoryKey][0] * 100)), 'national' => Localization::digits(round($must[$categoryKey][1] * 100))]) }}
                            </p>
                        @endif
                    @endforeach
                </aside>
            </div>
        </div>
    </x-site.olympiad-shell>
</x-layouts.app>
