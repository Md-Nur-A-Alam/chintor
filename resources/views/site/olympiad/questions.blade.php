@use('App\Models\OlympiadQuestion')
@use('App\Support\Localization')
@use('App\Support\OlympiadConcepts')
@use('App\Support\OlympiadQuestionSearch')

{{--
    Question bank. Every filter is a plain GET field (works without
    JavaScript; the URL can be shared) and most take several values at once.
    With JavaScript the form submits itself shortly after a change, so a few
    chips can be picked in a row. view=stats swaps the list for counts.
--}}
@php
    $url = fn (array $params = []): string => Localization::route('olympiad.questions', $params);
    $viewParams = $view === 'stats' ? ['view' => 'stats'] : [];
    $selectClasses = 'h-11 w-full rounded-xl bg-surface px-3 text-ink ring-1 ring-line-strong ring-inset focus:ring-2 focus:ring-focus';
    $areaOrder = array_keys(OlympiadConcepts::AREAS);

    $active = [];
    foreach ($search->categories as $value) {
        $active[] = [__("site.olympiad.categories.{$value}.name"), $search->without('category', $value)];
    }
    foreach ($search->years as $value) {
        $active[] = [Localization::digits($value), $search->without('year', $value)];
    }
    foreach ($search->rounds as $value) {
        $active[] = [__("site.olympiad.rounds.{$value}.name"), $search->without('round', $value)];
    }
    foreach ($search->areas as $value) {
        $active[] = [OlympiadConcepts::areaName($value), $search->without('area', $value)];
    }
    foreach ($search->topics as $value) {
        $active[] = [OlympiadConcepts::name($value), $search->without('topic', $value)];
    }
    if ($search->matchAll && count($search->topics) > 1) {
        $active[] = [__('olympiad.bank.match_all_chip'), $search->without('match')];
    }
    if ($search->set) {
        $active[] = [$sets[$search->set] ?? $search->set, $search->without('set')];
    }
    if ($search->figures) {
        $active[] = [__('site.olympiad.filters.figures'), $search->without('figures')];
    }
    if ($search->checked) {
        $active[] = [__('olympiad.bank.checked'), $search->without('checked')];
    }
    if ($search->codes) {
        $active[] = [__('olympiad.bank.codes', ['count' => Localization::digits(count($search->codes))]), $search->without('code')];
    }
    if ($search->text) {
        $active[] = ['“'.$search->text.'”', $search->without('q')];
    }
@endphp

<x-layouts.app :title="__('site.olympiad.questions_title')" :description="__('site.olympiad.questions_subtitle')">
    <x-site.olympiad-shell active="questions">
        <x-site.page-hero :eyebrow="__('site.olympiad.title')" :title="__('site.olympiad.questions_title')" :subtitle="__('site.olympiad.questions_subtitle')" />

        <div class="container-page grid gap-8 py-10 lg:py-14 xl:grid-cols-[19rem_minmax(0,1fr)]" x-data="{ filters: false }">
            {{-- Filters --}}
            <div x-bind:class="filters ? 'block' : 'hidden xl:block'" class="hidden xl:block" id="question-filters">
                <form
                    method="GET"
                    action="{{ $url() }}"
                    x-data="{ timer: null }"
                    x-on:change="if ($event.target.name !== 'q') { clearTimeout(timer); timer = setTimeout(() => $el.requestSubmit(), 650) }"
                    class="grid content-start gap-5 rounded-[1.5rem] bg-surface p-5 shadow-card ring-1 ring-line xl:sticky xl:top-28 xl:max-h-[calc(100dvh-8rem)] xl:overflow-y-auto"
                >
                    @if ($view === 'stats')
                        <input type="hidden" name="view" value="stats">
                    @endif
                    @foreach ($search->codes as $code)
                        <input type="hidden" name="code[]" value="{{ $code }}">
                    @endforeach

                    <div class="flex items-center justify-between">
                        <p class="flex items-center gap-2 font-bold text-ink"><x-icon name="filter" class="size-4 text-accent-ink" /> {{ __('olympiad.bank.filters') }}</p>
                        @if ($search->activeCount() > 0)
                            <a href="{{ $url($viewParams) }}" class="text-sm font-semibold text-accent-ink hover:underline">{{ __('olympiad.bank.clear_all') }}</a>
                        @endif
                    </div>

                    <div class="grid gap-1.5">
                        <label for="q" class="text-sm font-semibold text-ink">{{ __('site.olympiad.filters.search') }}</label>
                        <div class="relative">
                            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-subtle" />
                            <input id="q" type="search" name="q" value="{{ $search->text }}" placeholder="{{ __('olympiad.bank.search_placeholder') }}" class="{{ $selectClasses }} pl-9">
                        </div>
                    </div>

                    <fieldset class="grid gap-2">
                        <legend class="mb-2 text-sm font-semibold text-ink">{{ __('olympiad.bank.categories') }}</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach (OlympiadQuestion::CATEGORIES as $category)
                                <x-site.filter-chip name="category[]" :value="$category" :checked="in_array($category, $search->categories, true)">
                                    {{ __("site.olympiad.categories.{$category}.name") }}
                                    <span class="font-normal opacity-75">{{ __("site.olympiad.categories.{$category}.classes") }}</span>
                                </x-site.filter-chip>
                            @endforeach
                        </div>
                    </fieldset>

                    <fieldset class="grid gap-2">
                        <legend class="mb-2 text-sm font-semibold text-ink">{{ __('olympiad.bank.years') }}</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($years as $year)
                                <x-site.filter-chip name="year[]" :value="$year" :checked="in_array($year, $search->years, true)">{{ Localization::digits($year) }}</x-site.filter-chip>
                            @endforeach
                        </div>
                    </fieldset>

                    <fieldset class="grid gap-2">
                        <legend class="mb-2 text-sm font-semibold text-ink">{{ __('olympiad.bank.rounds') }}</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach (OlympiadQuestion::ROUNDS as $round)
                                <x-site.filter-chip name="round[]" :value="$round" :checked="in_array($round, $search->rounds, true)">{{ __("site.olympiad.rounds.{$round}.name") }}</x-site.filter-chip>
                            @endforeach
                        </div>
                    </fieldset>

                    <fieldset class="grid gap-2">
                        <legend class="mb-2 text-sm font-semibold text-ink">{{ __('olympiad.bank.areas') }}</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($areaOrder as $area)
                                <x-site.filter-chip name="area[]" :value="$area" :checked="in_array($area, $search->areas, true)">{{ OlympiadConcepts::areaName($area) }}</x-site.filter-chip>
                            @endforeach
                        </div>
                    </fieldset>

                    <fieldset class="grid gap-2">
                        <legend class="mb-1 text-sm font-semibold text-ink">{{ __('olympiad.bank.topics') }}</legend>
                        <p class="text-xs text-ink-subtle">{{ __('olympiad.bank.topics_hint') }}</p>
                        <label class="flex items-start gap-2.5 rounded-xl bg-surface-muted p-3 text-sm text-ink">
                            <input type="checkbox" name="match" value="all" @checked($search->matchAll) class="mt-0.5 size-4 accent-[var(--accent)]">
                            {{ __('olympiad.bank.match_all') }}
                        </label>
                        <div class="grid gap-1.5">
                            @foreach ($areaOrder as $area)
                                @php($inArea = OlympiadConcepts::inArea($area))
                                @php($picked = count(array_intersect(array_keys($inArea), $search->topics)))
                                <details class="group rounded-xl ring-1 ring-line" @if ($picked > 0) open @endif>
                                    <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-2 px-3 text-sm font-semibold text-ink [&::-webkit-details-marker]:hidden">
                                        <span>{{ OlympiadConcepts::areaName($area) }}</span>
                                        <span class="flex items-center gap-2">
                                            @if ($picked > 0)
                                                <span class="rounded-full bg-brand px-2 py-0.5 text-xs text-brand-ink">{{ __('olympiad.bank.selected', ['count' => Localization::digits($picked)]) }}</span>
                                            @endif
                                            <x-icon name="chevron-down" class="size-4 text-ink-subtle transition group-open:rotate-180" />
                                        </span>
                                    </summary>
                                    <div class="flex flex-wrap gap-1.5 px-3 pb-3">
                                        @foreach ($inArea as $concept => $name)
                                            <x-site.filter-chip name="topic[]" :value="$concept" :checked="in_array($concept, $search->topics, true)">{{ $name }}</x-site.filter-chip>
                                        @endforeach
                                    </div>
                                </details>
                            @endforeach
                        </div>
                    </fieldset>

                    <details class="group rounded-xl ring-1 ring-line" @if ($search->set || $search->figures || $search->checked || $search->repeats) open @endif>
                        <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between px-3 text-sm font-semibold text-ink [&::-webkit-details-marker]:hidden">
                            {{ __('olympiad.bank.more') }} <x-icon name="chevron-down" class="size-4 text-ink-subtle transition group-open:rotate-180" />
                        </summary>
                        <div class="grid gap-3 px-3 pb-3">
                            <div class="grid gap-1.5">
                                <label for="set" class="text-sm font-medium text-ink">{{ __('olympiad.bank.set') }}</label>
                                <select id="set" name="set" class="{{ $selectClasses }}">
                                    <option value="">{{ __('olympiad.bank.any_set') }}</option>
                                    @foreach ($sets as $key => $name)
                                        <option value="{{ $key }}" @selected($search->set === $key)>{{ $name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @foreach (['figures' => __('site.olympiad.filters.figures'), 'checked' => __('olympiad.bank.checked'), 'repeats' => __('olympiad.bank.repeats')] as $field => $label)
                                <label class="flex items-start gap-2.5 text-sm text-ink">
                                    <input type="checkbox" name="{{ $field }}" value="1" @checked($search->{$field}) class="mt-0.5 size-4 accent-[var(--accent)]">
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </details>

                    <div class="grid gap-1.5">
                        <label for="sort" class="text-sm font-semibold text-ink">{{ __('olympiad.bank.sort') }}</label>
                        <select id="sort" name="sort" class="{{ $selectClasses }}">
                            @foreach (OlympiadQuestionSearch::SORTS as $sort)
                                <option value="{{ $sort }}" @selected($search->sort === $sort)>{{ __("olympiad.bank.sorts.{$sort}") }}</option>
                            @endforeach
                        </select>
                    </div>

                    <x-button type="submit" class="w-full">{{ __('olympiad.bank.apply') }}</x-button>
                </form>
            </div>

            {{-- Results --}}
            <div class="min-w-0">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div role="tablist" class="inline-flex rounded-full bg-surface-muted p-1 ring-1 ring-line">
                        @foreach (['list' => 'list', 'stats' => 'chart'] as $tab => $icon)
                            <a
                                role="tab"
                                href="{{ $url($search->params(['view' => $tab === 'stats' ? 'stats' : null])) }}"
                                aria-selected="{{ $view === $tab ? 'true' : 'false' }}"
                                @class([
                                    'inline-flex min-h-10 items-center gap-2 rounded-full px-4 text-sm font-semibold transition',
                                    'bg-surface-raised text-ink shadow-card' => $view === $tab,
                                    'text-ink-muted hover:text-ink' => $view !== $tab,
                                ])
                            ><x-icon :name="$icon" class="size-4" /> {{ __("olympiad.bank.tabs.{$tab}") }}</a>
                        @endforeach
                    </div>
                    <div class="flex items-center gap-3">
                        <p class="text-sm font-semibold text-ink-muted" aria-live="polite">{{ __('site.olympiad.results', ['count' => Localization::digits($questions->total())]) }}</p>
                        <button type="button" x-on:click="filters = ! filters; if (filters) $nextTick(() => document.getElementById('question-filters').scrollIntoView({ behavior: 'smooth' }))" x-bind:aria-expanded="filters.toString()" aria-controls="question-filters" class="inline-flex min-h-10 cursor-pointer items-center gap-2 rounded-full bg-surface px-4 text-sm font-semibold text-ink ring-1 ring-line xl:hidden">
                            <x-icon name="filter" class="size-4" />
                            {{ __('olympiad.bank.filters') }}
                            @if ($search->activeCount() > 0)
                                <span class="rounded-full bg-accent px-1.5 text-xs text-on-accent">{{ Localization::digits($search->activeCount()) }}</span>
                            @endif
                        </button>
                    </div>
                </div>

                @if ($active !== [])
                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        <span class="text-xs font-semibold text-ink-subtle">{{ __('olympiad.bank.active') }}:</span>
                        @foreach ($active as [$label, $params])
                            <a href="{{ $url($params + $viewParams) }}" class="inline-flex min-h-8 items-center gap-1.5 rounded-full bg-brand-soft px-3 text-xs font-semibold text-brand ring-1 ring-brand/20 transition hover:bg-brand hover:text-brand-ink">
                                {{ $label }} <x-icon name="close" class="size-3.5" />
                            </a>
                        @endforeach
                    </div>
                @endif

                <div class="mt-6">
                    @if ($view === 'stats')
                        @include('site.olympiad.partials.bank-stats')
                    @else
                        @forelse ($questions as $question)
                            <div class="mb-5">
                                @include('site.olympiad.partials.question-card', ['question' => $question])
                            </div>
                        @empty
                            <p class="rounded-[1.5rem] bg-surface p-10 text-center text-ink-muted ring-1 ring-line">{{ __('site.olympiad.no_results') }}</p>
                        @endforelse

                        <div class="mt-8">{{ $questions->links() }}</div>
                    @endif
                </div>
                <p class="mt-8 text-xs text-ink-subtle">{{ __('site.olympiad.disclaimer') }}</p>
            </div>
        </div>
    </x-site.olympiad-shell>
</x-layouts.app>
