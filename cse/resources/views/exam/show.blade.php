{{--
    Taking a mock exam: every question on one page, nothing marked until the
    paper is handed in. The clock stays in view and hands the paper in at zero.
--}}
<x-cse::layout :title="__('cse::ui.exam.title')">
    <form method="POST" action="{{ route('cse.exam.submit', $exam) }}" x-ref="paper"
          x-data="cseExam({ endsAt: {{ $exam->ends_at->getTimestampMs() }}, total: {{ $questions->count() }} })" x-on:change="count()">
        @csrf
        <div class="sticky top-16 z-10 -mx-4 mb-5 flex flex-wrap items-center gap-3 border-b border-line bg-canvas/90 px-4 py-3 backdrop-blur sm:-mx-6 sm:px-6 2xl:-mx-10 2xl:px-10">
            <h1 class="text-lg font-bold text-ink">{{ __('cse::ui.exam.title') }}</h1>
            <span class="rounded-full bg-surface-muted px-3 py-1 text-sm font-semibold tabular-nums text-ink-muted"><span x-text="answered">0</span> / {{ $questions->count() }}</span>
            @if ($exam->settings['negative'] > 0)
                <span class="hidden rounded-full bg-accent-soft px-3 py-1 text-xs font-semibold text-accent-ink sm:inline">{{ __('cse::ui.exam.negative_on', ['value' => $exam->settings['negative']]) }}</span>
            @endif
            <span class="ms-auto inline-flex items-center gap-2 rounded-xl px-3 py-1.5 text-lg font-bold tabular-nums"
                  x-bind:class="left < 300 ? 'bg-rose-500/15 text-rose-700 dark:text-rose-300' : 'bg-surface text-ink ring-1 ring-line'" role="timer" aria-live="off">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 8v4l3 2M12 3a9 9 0 100 18 9 9 0 000-18z"/></svg>
                <span x-text="clock">--:--</span>
            </span>
            <button type="submit" class="inline-flex min-h-10 cursor-pointer items-center rounded-xl bg-accent px-4 font-semibold text-on-accent hover:bg-accent-hover"
                    x-on:click="if (answered < total && ! confirm(@js(__('cse::ui.exam.confirm')))) { $event.preventDefault() }">{{ __('cse::ui.exam.submit') }}</button>
        </div>

        <div class="columns-1 gap-4 md:columns-2 xl:columns-3 2xl:columns-4 [&>*]:mb-4 [&>*]:break-inside-avoid">
            @foreach ($questions as $question)
                <fieldset class="rounded-card border border-line bg-surface p-4 shadow-card sm:p-5">
                    <legend class="sr-only">{{ __('cse::ui.exam.question', ['number' => $loop->iteration]) }}</legend>
                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                        <span class="grid h-6 min-w-6 place-items-center rounded-md bg-brand px-1.5 font-bold text-brand-ink">{{ $loop->iteration }}</span>
                        <span class="rounded-full bg-brand-soft px-2 py-0.5 font-semibold text-brand dark:text-teal-200">{{ $question->topic?->displayName() }}</span>
                    </div>
                    <div class="cse-prose mt-3 font-semibold text-ink">{!! $question->questionHtml() !!}</div>
                    <div class="mt-3 grid gap-2">
                        @foreach ($question->options as $index => $option)
                            <label class="flex min-h-11 cursor-pointer items-center gap-2.5 rounded-xl border border-line px-3 py-2 text-sm text-ink hover:bg-surface-muted has-[:checked]:border-brand has-[:checked]:bg-brand-soft has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-focus/40">
                                <input type="radio" name="answers[{{ $question->id }}]" value="{{ $index }}" class="sr-only">
                                <span class="grid size-6 shrink-0 place-items-center rounded-full bg-surface-muted text-xs font-bold text-ink-muted">{{ chr(65 + $index) }}</span>
                                <span class="min-w-0 break-words">{!! $question->optionHtml($index) !!}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
        </div>

        <div class="mt-4 text-center">
            <button type="submit" class="inline-flex min-h-12 cursor-pointer items-center rounded-xl bg-accent px-8 font-semibold text-on-accent hover:bg-accent-hover">{{ __('cse::ui.exam.submit') }}</button>
        </div>
    </form>
</x-cse::layout>
