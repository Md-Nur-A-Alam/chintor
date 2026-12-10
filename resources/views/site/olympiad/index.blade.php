@use('App\Support\Localization')
@use('App\Support\OlympiadConcepts')

{{--
    Math Olympiad guide hub: the numbers, how BdMO works, the analysis in
    brief, which areas and topics come most (each area linked to the book
    volume that teaches it) and recent national questions.
--}}
@php
    $years = $stats['years'];
    $areaOrder = array_keys(OlympiadConcepts::AREAS);
    $guideParts = [
        'questions' => ['icon' => 'search', 'url' => Localization::route('olympiad.questions'), 'body' => __('olympiad.guide.parts.questions', ['count' => Localization::digits($stats['total'])])],
        'topics' => ['icon' => 'map', 'url' => Localization::route('olympiad.topic-map'), 'body' => __('olympiad.guide.parts.topics')],
        'path' => ['icon' => 'route', 'url' => Localization::route('olympiad.path'), 'body' => __('olympiad.guide.parts.path')],
        'report' => ['icon' => 'chart', 'url' => Localization::route('olympiad.report'), 'body' => __('olympiad.guide.parts.report')],
        'roadmap' => ['icon' => 'flag', 'url' => Localization::route('olympiad.roadmap'), 'body' => __('olympiad.guide.parts.roadmap')],
    ];
@endphp

<x-layouts.app :title="__('site.olympiad.title')" :description="__('site.olympiad.subtitle')">
<x-site.olympiad-shell active="start">
    {{-- Hero --}}
    <section class="relative overflow-hidden border-b border-line">
        <div aria-hidden="true" class="bg-aurora animate-aurora pointer-events-none absolute -inset-[10%]"></div>
        <div aria-hidden="true" class="bg-dots pointer-events-none absolute inset-0"></div>
        <div class="container-page relative py-14 lg:py-20">
            <p class="animate-rise inline-flex items-center gap-2 rounded-full bg-surface-raised px-3.5 py-1.5 text-sm font-semibold text-ink shadow-card ring-1 ring-line">
                <x-icon name="target" class="size-4 text-accent-ink" /> {{ __('site.olympiad.eyebrow') }}
            </p>
            <h1 class="animate-rise mt-6 max-w-3xl text-4xl leading-tight font-bold tracking-tight text-balance text-ink sm:text-6xl" style="--delay: 1">{{ __('site.olympiad.title') }}</h1>
            <p class="animate-rise mt-5 max-w-2xl text-lg text-pretty text-ink-muted sm:text-xl" style="--delay: 2">{{ __('site.olympiad.subtitle') }}</p>

            <div class="animate-rise mt-8 flex flex-col gap-3 sm:flex-row" style="--delay: 3">
                <x-button :href="Localization::route('olympiad.questions')" size="lg">{{ __('site.olympiad.browse_questions') }} <x-icon name="arrow-right" class="size-5" /></x-button>
                <x-button :href="Localization::route('olympiad.analysis')" variant="secondary" size="lg">{{ __('site.olympiad.read_analysis') }}</x-button>
            </div>

            <dl class="mt-12 grid grid-cols-2 gap-4 lg:grid-cols-4">
                @foreach ([
                    'questions' => $stats['total'],
                    'years' => count($years),
                    'topics' => count(OlympiadConcepts::CONCEPTS),
                    'figures' => $stats['with_figures'],
                ] as $key => $value)
                    <div data-reveal style="--reveal-index: {{ $loop->index }}" class="rounded-[1.5rem] bg-surface p-5 shadow-card ring-1 ring-line">
                        <dd class="text-3xl font-bold text-ink tabular-nums sm:text-4xl">
                            <span data-count-to="{{ $value }}" data-count-decimals="0" data-count-grouping="0" data-count-bangla="{{ app()->getLocale() === 'bn' ? 1 : 0 }}">{{ Localization::digits($value) }}</span>
                        </dd>
                        <dt class="mt-1 text-sm text-ink-muted">{{ __("site.olympiad.stats.{$key}") }}</dt>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- How BdMO works --}}
    <x-site.section id="how" :eyebrow="__('site.olympiad.eyebrow')" :title="__('site.olympiad.how_title')" :subtitle="__('site.olympiad.how_subtitle')">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-[1fr_1.6fr]">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-1">
                @foreach (['primary', 'junior'] as $category)
                    <div data-reveal style="--reveal-index: {{ $loop->index }}" class="rounded-[1.5rem] bg-gradient-to-br p-6 text-white shadow-card {{ $category === 'primary' ? 'from-coral-600 to-coral-800' : 'from-teal-700 to-teal-900' }}">
                        <p class="text-2xl font-bold">{{ __("site.olympiad.categories.{$category}.name") }}</p>
                        <p class="mt-1 text-white/85">{{ __("site.olympiad.categories.{$category}.classes") }}</p>
                    </div>
                @endforeach
            </div>
            <ol class="relative grid gap-4 sm:grid-cols-2">
                @foreach (['selection', 'regional', 'divisional', 'national'] as $round)
                    <li data-reveal style="--reveal-index: {{ $loop->index }}" class="rounded-[1.5rem] bg-surface p-6 shadow-card ring-1 ring-line">
                        <span class="grid size-10 place-items-center rounded-full bg-accent text-sm font-bold text-on-accent">{{ Localization::digits($loop->iteration) }}</span>
                        <p class="mt-4 text-lg font-bold text-ink">{{ __("site.olympiad.rounds.{$round}.name") }}</p>
                        <p class="mt-1 text-ink-muted">{{ __("site.olympiad.rounds.{$round}.body") }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </x-site.section>

    {{-- The parts of the guide, for a first visit --}}
    <x-site.section id="guide" :band="true" :title="__('olympiad.guide.title')" :subtitle="__('olympiad.guide.subtitle')">
        <ol class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($guideParts as $key => $part)
                <li data-reveal style="--reveal-index: {{ $loop->index }}">
                    <a href="{{ $part['url'] }}" class="group flex h-full flex-col rounded-[1.5rem] bg-surface p-6 shadow-card ring-1 ring-line transition hover:-translate-y-0.5 hover:ring-line-strong">
                        <span class="flex items-center justify-between">
                            <span class="grid size-12 place-items-center rounded-2xl bg-accent-soft text-accent-ink transition group-hover:bg-accent group-hover:text-on-accent">
                                <x-icon :name="$part['icon']" class="size-6" />
                            </span>
                            <span class="text-sm font-bold text-ink-subtle tabular-nums">{{ Localization::digits($loop->iteration) }}</span>
                        </span>
                        <span class="mt-5 text-xl font-bold text-ink">{{ __("olympiad.nav.items.{$key}.name") }}</span>
                        <span class="mt-1 flex-1 text-ink-muted">{{ $part['body'] }}</span>
                        <span class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-accent-ink">{{ __('olympiad.guide.open') }} <x-icon name="arrow-right" class="size-4 transition group-hover:translate-x-0.5" /></span>
                    </a>
                </li>
            @endforeach
        </ol>
    </x-site.section>

    {{-- The analysis in brief --}}
    @if ($summary !== [])
        <x-site.section id="summary" :title="__('site.olympiad.summary_title')" :band="true" :action-url="Localization::route('olympiad.analysis')" :action-label="__('site.olympiad.read_analysis')">
            <ul class="grid gap-4 md:grid-cols-2">
                @foreach ($summary as $point)
                    <li data-reveal style="--reveal-index: {{ min($loop->index, 5) }}" class="flex gap-3 rounded-[1.5rem] bg-surface p-5 leading-relaxed text-ink-muted shadow-card ring-1 ring-line [&_strong]:text-ink">
                        <span class="mt-1 grid size-7 shrink-0 place-items-center rounded-full bg-accent-soft text-accent-ink"><x-icon name="check" class="size-4" /></span>
                        <span>{!! $point !!}</span>
                    </li>
                @endforeach
            </ul>
        </x-site.section>
    @endif

    {{-- Areas and top topics, per category --}}
    <x-site.section id="areas" :title="__('site.olympiad.areas_title')" :subtitle="__('site.olympiad.areas_subtitle')">
        <div x-data="{ category: 'primary' }">
            <div role="tablist" class="mb-8 inline-flex rounded-full bg-surface-muted p-1 ring-1 ring-line">
                @foreach (['primary', 'junior'] as $category)
                    <button type="button" role="tab" x-on:click="category = @js($category)" x-bind:aria-selected="category === @js($category)" x-bind:class="category === @js($category) ? 'bg-surface-raised text-ink shadow-card' : 'text-ink-muted'" class="inline-flex min-h-11 cursor-pointer items-center rounded-full px-5 text-sm font-semibold transition">
                        {{ __("site.olympiad.categories.{$category}.name") }} · {{ __("site.olympiad.categories.{$category}.classes") }}
                    </button>
                @endforeach
            </div>

            @foreach (['primary', 'junior'] as $category)
                <div x-show="category === @js($category)" @if ($category !== 'primary') x-cloak @endif class="grid gap-10 lg:grid-cols-2">
                    <ul class="grid gap-3">
                        @foreach ($areaOrder as $area)
                            @php($share = $stats['areas'][$category][$area] ?? 0)
                            @php($book = $siteFeatures->enabled('books') ? ($books[$area] ?? null) : null)
                            <li class="rounded-2xl bg-surface p-4 shadow-card ring-1 ring-line">
                                <div class="flex items-center justify-between gap-3">
                                    <a href="{{ Localization::route('olympiad.questions', ['category' => $category, 'area' => $area]) }}" class="font-bold text-ink hover:text-accent-ink">{{ OlympiadConcepts::areaName($area) }}</a>
                                    <span class="font-bold text-accent-ink tabular-nums">{{ Localization::digits($share) }}%</span>
                                </div>
                                <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-surface-muted">
                                    <div data-reveal class="reveal-line h-full rounded-full bg-accent" style="width: {{ max(2, $share) }}%"></div>
                                </div>
                                @if ($book)
                                    <a href="{{ Localization::route('books.show', ['book' => $book]) }}" class="mt-2 inline-flex items-center gap-1.5 text-xs font-semibold text-brand hover:underline">
                                        <x-icon name="book" class="size-3.5" /> {{ __('site.olympiad.learn_with', ['book' => $book->translate('subtitle') ?: $book->translate('title')]) }}
                                    </a>
                                @endif
                            </li>
                        @endforeach
                    </ul>

                    <div>
                        <h3 class="text-xl font-bold text-ink">{{ __('site.olympiad.top_title') }}</h3>
                        <p class="mt-1 text-sm text-ink-muted">{{ __('site.olympiad.top_subtitle') }}</p>
                        @php($top = $stats['topics'][$category] ?? [])
                        @php($max = max([1, ...array_values($top)]))
                        <ol class="mt-4 grid gap-2">
                            @foreach ($top as $concept => $count)
                                <li>
                                    <a href="{{ Localization::route('olympiad.topics.show', ['concept' => $concept]) }}" class="group grid grid-cols-[1.75rem_1fr_auto] items-center gap-3 rounded-xl px-3 py-2.5 transition hover:bg-surface">
                                        <span class="text-sm font-bold text-ink-subtle">{{ Localization::digits($loop->iteration) }}</span>
                                        <span>
                                            <span class="block font-semibold text-ink group-hover:text-accent-ink">{{ OlympiadConcepts::name($concept) }}</span>
                                            <span class="mt-1 block h-1.5 rounded-full bg-brand/70" style="width: {{ round($count / $max * 100) }}%"></span>
                                        </span>
                                        <span class="text-sm text-ink-muted tabular-nums">{{ Localization::digits($count) }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </div>
            @endforeach
        </div>
    </x-site.section>

    {{-- Recent national questions --}}
    @if ($latest->isNotEmpty())
        <x-site.section id="latest" :title="__('site.olympiad.latest_title')" :band="true" :action-url="Localization::route('olympiad.questions', ['round' => 'national'])">
            <div class="grid gap-5 lg:grid-cols-2">
                @foreach ($latest as $question)
                    <x-reveal :index="$loop->index">@include('site.olympiad.partials.question-card', ['question' => $question])</x-reveal>
                @endforeach
            </div>
        </x-site.section>
    @endif

    <section class="container-page pb-6">
        <p class="rounded-2xl bg-surface-muted p-5 text-sm leading-relaxed text-ink-muted">{{ __('site.olympiad.disclaimer') }}</p>
    </section>
</x-site.olympiad-shell>
</x-layouts.app>
