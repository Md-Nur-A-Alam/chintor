@use('App\Models\OlympiadQuestion')
@use('App\Support\Localization')
@use('App\Support\OlympiadConcepts')

{{--
    Question bank. Filters are a plain GET form (works without JavaScript;
    the URL can be shared); selects submit on change when JavaScript runs.
--}}
@php
    $selectClasses = 'h-11 w-full rounded-xl bg-surface px-3 text-ink ring-1 ring-line-strong ring-inset focus:ring-2 focus:ring-focus';
    $hasFilters = collect($filters)->filter()->isNotEmpty();
@endphp

<x-layouts.app :title="__('site.olympiad.questions_title')" :description="__('site.olympiad.questions_subtitle')">
    <x-site.page-hero :eyebrow="__('site.olympiad.title')" :title="__('site.olympiad.questions_title')" :subtitle="__('site.olympiad.questions_subtitle')" />

    <div class="container-page grid gap-8 py-10 lg:grid-cols-[18rem_1fr] lg:py-14">
        <form method="GET" action="{{ Localization::route('olympiad.questions') }}" x-data class="grid content-start gap-4 rounded-[1.5rem] bg-surface p-5 shadow-card ring-1 ring-line lg:sticky lg:top-28" x-on:change="if ($event.target.tagName === 'SELECT' || $event.target.type === 'checkbox') $el.submit()">
            <div class="grid gap-1.5">
                <label for="q" class="text-sm font-medium text-ink">{{ __('site.olympiad.filters.search') }}</label>
                <input id="q" type="search" name="q" value="{{ $filters['q'] }}" class="{{ $selectClasses }}">
            </div>
            <div class="grid gap-1.5">
                <label for="category" class="text-sm font-medium text-ink">{{ __('site.olympiad.filters.category') }}</label>
                <select id="category" name="category" class="{{ $selectClasses }}">
                    <option value="">{{ __('site.olympiad.filters.all') }}</option>
                    @foreach (OlympiadQuestion::CATEGORIES as $category)
                        <option value="{{ $category }}" @selected($filters['category'] === $category)>{{ __("site.olympiad.categories.{$category}.name") }} ({{ __("site.olympiad.categories.{$category}.classes") }})</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div class="grid gap-1.5">
                    <label for="year" class="text-sm font-medium text-ink">{{ __('site.olympiad.filters.year') }}</label>
                    <select id="year" name="year" class="{{ $selectClasses }}">
                        <option value="">{{ __('site.olympiad.filters.all') }}</option>
                        @foreach ($years as $year)
                            <option value="{{ $year }}" @selected($filters['year'] === $year)>{{ Localization::digits($year) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid gap-1.5">
                    <label for="round" class="text-sm font-medium text-ink">{{ __('site.olympiad.filters.round') }}</label>
                    <select id="round" name="round" class="{{ $selectClasses }}">
                        <option value="">{{ __('site.olympiad.filters.all') }}</option>
                        @foreach (OlympiadQuestion::ROUNDS as $round)
                            <option value="{{ $round }}" @selected($filters['round'] === $round)>{{ __("site.olympiad.rounds.{$round}.name") }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="grid gap-1.5">
                <label for="area" class="text-sm font-medium text-ink">{{ __('site.olympiad.filters.area') }}</label>
                <select id="area" name="area" class="{{ $selectClasses }}">
                    <option value="">{{ __('site.olympiad.filters.all') }}</option>
                    @foreach (array_keys(OlympiadConcepts::AREAS) as $area)
                        <option value="{{ $area }}" @selected($filters['area'] === $area)>{{ OlympiadConcepts::areaName($area) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid gap-1.5">
                <label for="topic" class="text-sm font-medium text-ink">{{ __('site.olympiad.filters.topic') }}</label>
                <select id="topic" name="topic" class="{{ $selectClasses }}">
                    <option value="">{{ __('site.olympiad.filters.all') }}</option>
                    @foreach (array_keys(OlympiadConcepts::AREAS) as $area)
                        <optgroup label="{{ OlympiadConcepts::areaName($area) }}">
                            @foreach (OlympiadConcepts::inArea($area) as $concept => $name)
                                <option value="{{ $concept }}" @selected($filters['topic'] === $concept)>{{ $name }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>
            <label class="inline-flex items-center gap-2.5 text-sm font-medium text-ink">
                <input type="checkbox" name="figures" value="1" @checked($filters['figures']) class="size-4 accent-[var(--accent)]">
                {{ __('site.olympiad.filters.figures') }}
            </label>
            <div class="flex gap-2">
                <x-button type="submit" class="flex-1">{{ __('site.olympiad.filters.apply') }}</x-button>
                @if ($hasFilters)
                    <x-button :href="Localization::route('olympiad.questions')" variant="ghost">{{ __('site.olympiad.filters.clear') }}</x-button>
                @endif
            </div>
        </form>

        <div class="min-w-0">
            <p class="mb-4 text-sm font-semibold text-ink-muted" aria-live="polite">{{ __('site.olympiad.results', ['count' => Localization::digits($questions->total())]) }}</p>

            @forelse ($questions as $question)
                <div class="mb-5">
                    @include('site.olympiad.partials.question-card', ['question' => $question])
                </div>
            @empty
                <p class="rounded-[1.5rem] bg-surface p-10 text-center text-ink-muted ring-1 ring-line">{{ __('site.olympiad.no_results') }}</p>
            @endforelse

            <div class="mt-8">{{ $questions->links() }}</div>
            <p class="mt-8 text-xs text-ink-subtle">{{ __('site.olympiad.disclaimer') }}</p>
        </div>
    </div>
</x-layouts.app>
