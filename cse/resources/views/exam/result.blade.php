{{-- A marked mock exam: score, time, topic breakdown (weakest first) and every question with its answer. --}}
@php
    $percent = $exam->percent();
    $skipped = count($exam->questions) - $exam->correct - $exam->wrong;
    $ring = 2 * M_PI * 42;
@endphp
<x-cse::layout :title="__('cse::ui.exam.result')">
    <a href="{{ route('cse.exam') }}" class="text-sm font-semibold text-ink-muted hover:underline">← {{ __('cse::ui.exam.title') }}</a>
    <h1 class="mt-2 text-2xl font-bold text-ink sm:text-3xl">{{ __('cse::ui.exam.result') }}</h1>
    <p class="mt-1 text-sm text-ink-subtle">{{ $exam->finished_at->translatedFormat('l, j F Y, g:i a') }}</p>

    <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-12">
        <section class="flex items-center gap-5 rounded-card border border-line bg-surface p-5 shadow-card xl:col-span-4">
            <div class="relative size-28 shrink-0">
                <svg viewBox="0 0 100 100" class="size-28 -rotate-90" aria-hidden="true">
                    <circle cx="50" cy="50" r="42" fill="none" stroke-width="10" class="stroke-surface-muted" />
                    <circle cx="50" cy="50" r="42" fill="none" stroke-width="10" stroke-linecap="round" class="{{ $percent >= 70 ? 'stroke-emerald-500' : ($percent >= 50 ? 'stroke-accent' : 'stroke-rose-500') }}" stroke-dasharray="{{ $ring }}" stroke-dashoffset="{{ $ring * (1 - $percent / 100) }}" />
                </svg>
                <span class="absolute inset-0 grid place-items-center text-2xl font-bold tabular-nums text-ink">{{ $percent }}%</span>
            </div>
            <div>
                <p class="text-sm font-semibold text-ink-muted">{{ __('cse::ui.exam.score') }}</p>
                <p class="text-3xl font-bold tabular-nums text-ink">{{ rtrim(rtrim(number_format($exam->score, 2), '0'), '.') }}<span class="text-lg text-ink-subtle"> / {{ count($exam->questions) }}</span></p>
                <p class="text-xs text-ink-subtle">{{ $exam->settings['negative'] > 0 ? __('cse::ui.exam.negative_on', ['value' => $exam->settings['negative']]) : __('cse::ui.exam.no_negative') }}</p>
            </div>
        </section>

        <dl class="grid grid-cols-2 gap-3 xl:col-span-3">
            @foreach ([['correct', $exam->correct, 'text-emerald-600 dark:text-emerald-400'], ['wrong', $exam->wrong, 'text-rose-600 dark:text-rose-400'], ['skipped', $skipped, 'text-ink'], ['time', __('cse::ui.exam.minutes_of', ['used' => $minutesUsed, 'total' => $exam->settings['minutes']]), 'text-ink']] as [$key, $value, $tone])
                <div class="rounded-card border border-line bg-surface p-3 shadow-card">
                    <dt class="text-xs font-semibold text-ink-subtle">{{ __("cse::ui.exam.$key") }}</dt>
                    <dd class="mt-1 text-xl font-bold tabular-nums {{ $tone }}">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>

        <section class="rounded-card border border-line bg-surface p-5 shadow-card md:col-span-2 xl:col-span-5">
            <h2 class="font-bold text-ink">{{ __('cse::ui.exam.by_topic') }}</h2>
            <ul class="mt-3 space-y-2.5">
                @foreach ($byTopic as $row)
                    <li>
                        <div class="flex justify-between gap-3 text-sm">
                            @if ($row['topic'])
                                <a href="{{ route('cse.bank.practice', $row['topic']) }}" class="truncate text-ink hover:underline">{{ $row['topic']->displayName() }}</a>
                            @endif
                            <span class="shrink-0 tabular-nums text-ink-muted">{{ $row['correct'] }}/{{ $row['total'] }}</span>
                        </div>
                        <div class="mt-1 flex h-2 overflow-hidden rounded-full bg-surface-muted">
                            <span class="bg-emerald-500" style="width: {{ $row['correct'] / max(1, $row['total']) * 100 }}%"></span>
                            <span class="bg-rose-500" style="width: {{ $row['wrong'] / max(1, $row['total']) * 100 }}%"></span>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-bold text-ink">{{ __('cse::ui.exam.paper') }}</h2>
        <div class="flex gap-2">
            @if ($exam->wrong > 0)<a href="{{ route('cse.review') }}" class="inline-flex min-h-10 items-center rounded-xl border border-line px-4 text-sm font-semibold text-ink hover:bg-surface-muted">{{ __('cse::ui.exam.to_review') }}</a>@endif
            <a href="{{ route('cse.exam') }}" class="inline-flex min-h-10 items-center rounded-xl bg-accent px-4 text-sm font-semibold text-on-accent hover:bg-accent-hover">{{ __('cse::ui.exam.again') }}</a>
        </div>
    </div>

    <div class="mt-4 columns-1 gap-4 md:columns-2 xl:columns-3 2xl:columns-4 [&>*]:mb-4 [&>*]:break-inside-avoid">
        @foreach ($questions as $question)
            @php
                $given = $answers->get($question->id);
                $state = $given === null ? 'skipped' : ($given === (int) $question->answer ? 'correct' : 'wrong');
            @endphp
            <article @class(['rounded-card border bg-surface p-4 shadow-card sm:p-5', 'border-emerald-500/50' => $state === 'correct', 'border-rose-500/50' => $state === 'wrong', 'border-line' => $state === 'skipped'])>
                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                    <span class="grid h-6 min-w-6 place-items-center rounded-md bg-brand px-1.5 font-bold text-brand-ink">{{ $loop->iteration }}</span>
                    <span class="rounded-full bg-brand-soft px-2 py-0.5 font-semibold text-brand dark:text-teal-200">{{ $question->topic?->displayName() }}</span>
                    <span @class(['ms-auto rounded-full px-2 py-0.5 font-semibold', 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' => $state === 'correct', 'bg-rose-500/15 text-rose-700 dark:text-rose-300' => $state === 'wrong', 'bg-surface-muted text-ink-muted' => $state === 'skipped'])>{{ __("cse::ui.exam.$state") }}</span>
                </div>
                <div class="cse-prose mt-3 font-semibold text-ink">{!! $question->questionHtml() !!}</div>
                <ul class="mt-3 grid gap-1.5 text-sm">
                    @foreach ($question->options as $index => $option)
                        <li @class(['flex items-center gap-2.5 rounded-xl border px-3 py-2', 'border-emerald-500 bg-emerald-500/10 text-ink' => $index === (int) $question->answer, 'border-rose-500 bg-rose-500/10 text-ink' => $index === $given && $index !== (int) $question->answer, 'border-line text-ink-muted' => $index !== (int) $question->answer && $index !== $given])>
                            <span class="grid size-6 shrink-0 place-items-center rounded-full bg-surface-muted text-xs font-bold text-ink-muted">{{ chr(65 + $index) }}</span>
                            <span class="min-w-0 break-words">{!! $question->optionHtml($index) !!}</span>
                        </li>
                    @endforeach
                </ul>
                @if ($question->explanation)
                    <div class="cse-prose mt-3 rounded-xl bg-surface-muted p-3 text-sm text-ink-muted">{!! $question->explanationHtml() !!}</div>
                @endif
            </article>
        @endforeach
    </div>
</x-cse::layout>
