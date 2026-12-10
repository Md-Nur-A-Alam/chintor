@use('App\Support\Localization')
@use('App\Support\OlympiadConcepts')

{{--
    One topic: how often it came (by year and category), the book volume
    that teaches it, related topics, practice and all its questions.
--}}
@php
    $name = OlympiadConcepts::name($concept);
    $years = $byYear->pluck('year')->unique()->sort()->values();
    $max = max(1, (int) $byYear->max('total'));
@endphp

<x-layouts.app :title="__('site.olympiad.topic_title', ['topic' => $name])" :description="__('site.olympiad.topic_lead', ['area' => OlympiadConcepts::areaName($area), 'count' => $questions->total()])">
<x-site.olympiad-shell active="topics">
    <x-site.page-hero :eyebrow="__('site.olympiad.title').' · '.OlympiadConcepts::areaName($area)" :title="$name" :subtitle="__('site.olympiad.topic_lead', ['area' => OlympiadConcepts::areaName($area), 'count' => Localization::digits($questions->total())])" />

    <div class="container-page grid grid-cols-1 gap-10 py-10 lg:grid-cols-[1fr_20rem] lg:py-14">
        <div class="min-w-0">
            @foreach ($questions as $question)
                <x-reveal :index="$loop->index" class="mb-5">@include('site.olympiad.partials.question-card', ['question' => $question])</x-reveal>
            @endforeach
            <div class="mt-8">{{ $questions->links() }}</div>
            <p class="mt-6 text-xs text-ink-subtle">{{ __('site.olympiad.tag_note') }} {{ __('site.olympiad.disclaimer') }}</p>
        </div>

        <aside class="grid content-start gap-5 lg:sticky lg:top-28">
            @if ($book && $siteFeatures->enabled('books'))
                <a href="{{ Localization::route('books.show', ['book' => $book]) }}" class="group flex gap-4 rounded-[1.5rem] bg-teal-900 p-5 text-white shadow-card">
                    @if ($book->cover_url)
                        <img src="{{ $book->cover_url }}" alt="" class="h-28 w-20 shrink-0 rounded-lg object-cover shadow-card transition group-hover:-rotate-3">
                    @endif
                    <span>
                        <span class="block text-xs font-semibold text-coral-300">{{ __('site.olympiad.book_title') }}</span>
                        <span class="mt-1 block font-bold">{{ $book->translate('title') }}</span>
                        <span class="block text-sm text-teal-100">{{ $book->translate('subtitle') }}</span>
                        <span class="mt-2 inline-flex items-center gap-1 text-sm font-semibold text-coral-300">{{ __('site.cta.buy_books') }} <x-icon name="arrow-right" class="size-4" /></span>
                    </span>
                </a>
            @endif

            @if ($years->isNotEmpty())
                <div class="rounded-[1.5rem] bg-surface p-5 shadow-card ring-1 ring-line">
                    <p class="font-bold text-ink">{{ __('site.olympiad.by_year') }}</p>
                    <ul class="mt-4 grid gap-2.5 text-sm">
                        @foreach ($years as $year)
                            <li class="grid grid-cols-[3rem_1fr] items-center gap-3">
                                <span class="font-semibold text-ink-muted">{{ Localization::digits($year) }}</span>
                                <span class="grid gap-1">
                                    @foreach (['primary' => 'bg-accent', 'junior' => 'bg-brand'] as $category => $color)
                                        @php($total = (int) ($byYear->first(fn ($row) => $row->year == $year && $row->category === $category)?->total ?? 0))
                                        <span class="flex items-center gap-2" title="{{ __("site.olympiad.categories.{$category}.name") }}">
                                            <span class="h-2 rounded-full {{ $color }}" style="width: {{ max(3, round($total / $max * 100)) }}%"></span>
                                            <span class="text-xs text-ink-subtle tabular-nums">{{ Localization::digits($total) }}</span>
                                        </span>
                                    @endforeach
                                </span>
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-3 flex gap-4 text-xs text-ink-subtle">
                        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-accent"></span>{{ __('site.olympiad.categories.primary.name') }}</span>
                        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-brand"></span>{{ __('site.olympiad.categories.junior.name') }}</span>
                    </p>
                </div>
            @endif

            @if ($related->isNotEmpty())
                <div class="rounded-[1.5rem] bg-surface p-5 shadow-card ring-1 ring-line">
                    <p class="font-bold text-ink">{{ __('site.olympiad.related', ['area' => OlympiadConcepts::areaName($area)]) }}</p>
                    <ul class="mt-3 flex flex-wrap gap-1.5 text-sm">
                        @foreach ($related as $key => $label)
                            <li><a href="{{ Localization::route('olympiad.topics.show', ['concept' => $key]) }}" class="inline-flex min-h-9 items-center rounded-full bg-surface-muted px-3 text-ink-muted ring-1 ring-line hover:text-ink">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($siteFeatures->enabled('arena'))
                <a href="{{ Localization::route('arena.index') }}" class="rounded-[1.5rem] bg-accent-soft p-5 ring-1 ring-accent/30 transition hover:ring-accent">
                    <span class="block font-bold text-ink">{{ __('site.olympiad.practice_title') }}</span>
                    <span class="mt-1 block text-sm text-ink-muted">{{ __('site.olympiad.practice_body') }}</span>
                </a>
            @endif
        </aside>
    </div>
</x-site.olympiad-shell>
</x-layouts.app>
