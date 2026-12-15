@use('App\Support\Localization')
@use('App\Support\OlympiadAnimations')
@use('App\Support\OlympiadConcepts')
@use('App\Support\OlympiadSolutions')

{{--
    One past BdMO question: where it is from, the text (Bangla, with the
    English version folded below), figures and its topics (main idea first,
    each linking to its topic page). The papers print no answers, so the
    folded solution is Chintor's own (see OlympiadSolutions); some also have
    an animated solution page (see OlympiadAnimations).
--}}
@php
    $concepts = $question->concepts();
    $solution = OlympiadSolutions::for($question);
    $animation = OlympiadAnimations::for($question);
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

    @if ($animation)
        <a href="{{ Localization::route('olympiad.solutions.show', ['code' => $animation['code']]) }}" class="mt-4 flex min-h-11 items-center justify-between gap-3 rounded-2xl bg-accent-soft px-4 font-semibold text-accent-ink ring-1 ring-accent/30 transition hover:ring-accent">
            <span class="inline-flex items-center gap-2"><x-icon name="play" class="size-4" /> {{ __('site.olympiad.animated.link') }}</span>
            <x-icon name="arrow-right" class="size-4" />
        </a>
    @endif

    @if ($solution)
        <details class="group mt-4 rounded-2xl bg-surface-muted ring-1 ring-line">
            <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 rounded-2xl px-4 font-semibold text-ink hover:text-brand">
                <span class="inline-flex items-center gap-2">
                    <x-icon name="check" class="size-4 text-brand" />
                    {{ __('site.olympiad.solution.show') }}
                </span>
                <x-icon name="chevron-down" class="size-4 text-ink-subtle transition group-open:rotate-180" />
            </summary>

            <div class="space-y-4 px-4 pb-4" lang="bn">
                @if (app()->getLocale() === 'en')
                    <p class="text-xs text-ink-subtle" lang="en">{{ __('site.olympiad.solution.bangla_only') }}</p>
                @endif

                @if (filled($solution['figure'] ?? null))
                    <figure class="overflow-x-auto rounded-xl bg-white p-3 ring-1 ring-line">
                        <div class="olympiad-figure mx-auto max-w-sm text-slate-800">{!! $solution['figure'] !!}</div>
                        <figcaption class="sr-only">{{ __('site.olympiad.solution.figure') }}</figcaption>
                    </figure>
                @endif

                @if ($solution['steps'] !== [])
                    <div>
                        <h3 class="text-sm font-bold text-ink-muted">{{ __('site.olympiad.solution.steps') }}</h3>
                        <ol class="mt-2 space-y-2 text-base leading-relaxed text-ink">
                            @foreach ($solution['steps'] as $step)
                                <li class="flex gap-3">
                                    <span class="mt-0.5 grid size-6 shrink-0 place-items-center rounded-full bg-brand-soft text-xs font-bold text-brand">{{ Localization::digits($loop->iteration) }}</span>
                                    <span class="min-w-0 break-words">{!! nl2br(e($step)) !!}</span>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @endif

                <p class="rounded-xl bg-brand px-4 py-3 font-bold text-brand-ink">
                    {{ __('site.olympiad.solution.answer') }}: <span class="break-words">{{ $solution['answer'] }}</span>
                </p>

                @if ($solution['topics'] !== [] || $solution['theorems'] !== [] || $solution['tricks'] !== [])
                    <div class="rounded-xl border border-dashed border-accent/50 p-3 text-sm">
                        <h3 class="font-bold text-accent-ink">{{ __('site.olympiad.solution.notes') }}</h3>
                        <dl class="mt-2 space-y-2">
                            @foreach (['topics', 'theorems', 'tricks'] as $kind)
                                @if ($solution[$kind] !== [])
                                    <div class="flex flex-wrap items-baseline gap-1.5">
                                        <dt class="font-semibold text-ink-muted">{{ __("site.olympiad.solution.{$kind}") }}:</dt>
                                        @foreach ($solution[$kind] as $name)
                                            <dd class="rounded-full bg-surface px-2.5 py-0.5 text-ink ring-1 ring-line">{{ $kind === 'topics' ? OlympiadConcepts::name($name) : $name }}</dd>
                                        @endforeach
                                    </div>
                                @endif
                            @endforeach
                        </dl>
                    </div>
                @endif
            </div>
        </details>
    @endif
</article>
