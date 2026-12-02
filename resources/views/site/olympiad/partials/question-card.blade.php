@use('App\Support\Localization')
@use('App\Support\OlympiadConcepts')

{{--
    One past BdMO question: where it is from, the text (Bangla, with the
    English version folded below), figures and its topics (main idea first,
    each linking to its topic page). No answer: the papers print none.
--}}
@php
    $concepts = $question->concepts();
    $setName = $question->set_name ? $question->translate('set_name') : null;
@endphp

<article class="rounded-[1.5rem] bg-surface p-5 shadow-card ring-1 ring-line sm:p-6">
    <header class="flex flex-wrap items-center justify-between gap-2 text-sm">
        <p class="flex flex-wrap items-center gap-1.5 font-semibold text-ink-muted">
            <span class="rounded-full bg-brand-soft px-2.5 py-0.5 text-brand">{{ Localization::digits($question->year) }}</span>
            <span>{{ __("site.olympiad.categories.{$question->category}.name") }}</span>
            <span aria-hidden="true">·</span>
            <span>{{ __("site.olympiad.rounds.{$question->round}.name") }}</span>
            @if ($setName)
                <span aria-hidden="true">·</span>
                <span>{{ $setName }}</span>
            @endif
        </p>
        <p class="flex items-center gap-2 text-ink-subtle">
            <span class="font-semibold text-accent-ink">{{ __('site.olympiad.number', ['number' => Localization::digits($question->number)]) }}</span>
            @if ($question->marks)
                <span>· {{ __('site.olympiad.marks', ['marks' => Localization::digits($question->marks)]) }}</span>
            @endif
        </p>
    </header>

    <div class="mt-3 text-lg leading-relaxed text-ink" lang="{{ app()->getLocale() === 'en' && $question->text_en ? 'en' : 'bn' }}">{!! nl2br(e($question->text())) !!}</div>

    @if ($question->figureUrls() !== [])
        <div class="mt-4 flex flex-wrap gap-3">
            @foreach ($question->figureUrls() as $figure)
                <a href="{{ $figure }}" target="_blank" rel="noopener" class="block rounded-xl bg-white p-2 ring-1 ring-line">
                    <img src="{{ $figure }}" alt="{{ __('site.olympiad.figure') }}" loading="lazy" decoding="async" class="max-h-56 w-auto">
                </a>
            @endforeach
        </div>
    @endif

    @if (app()->getLocale() === 'bn' && $question->text_en)
        <details class="mt-3 text-sm">
            <summary class="cursor-pointer font-semibold text-ink-muted hover:text-ink">{{ __('site.olympiad.english') }}</summary>
            <p class="mt-2 leading-relaxed text-ink-muted" lang="en">{!! nl2br(e($question->text_en)) !!}</p>
        </details>
    @endif

    @if ($concepts !== [])
        <ul class="mt-4 flex flex-wrap gap-1.5 text-xs font-semibold">
            @foreach ($concepts as $concept)
                <li>
                    <a href="{{ Localization::route('olympiad.topics.show', ['concept' => $concept]) }}" @class([
                        'inline-flex min-h-8 items-center rounded-full px-3 transition',
                        'bg-accent text-on-accent' => $loop->first,
                        'bg-surface-muted text-ink-muted ring-1 ring-line hover:text-ink' => ! $loop->first,
                    ])>{{ OlympiadConcepts::name($concept) }}</a>
                </li>
            @endforeach
        </ul>
    @endif

    @if (count($question->same_as ?? []) > 0)
        <p class="mt-3 text-xs text-ink-subtle">{{ __('site.olympiad.same_as', ['count' => Localization::digits(count($question->same_as))]) }}</p>
    @endif
</article>
