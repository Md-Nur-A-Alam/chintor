{{--
    One question-bank MCQ. In practice the picked option is kept in the
    owner's progress (it stays answered on any device); with "fresh" (the
    revision queue) every visit starts unanswered. Each answer is also sent
    to the server as an attempt. Keys 1–4 answer while the card has focus.
--}}
@props(['question', 'number', 'fresh' => false, 'mode' => 'practice', 'showTopic' => false])
<article class="rounded-card border border-line bg-surface p-4 shadow-card outline-none focus-within:ring-2 focus-within:ring-focus/30 sm:p-5"
         x-data="cseQuestion({ type: 'bank', id: {{ $question->id }}, answer: {{ $question->answer }}, fresh: @js($fresh), mode: @js($mode) })"
         x-on:keydown="keys($event)">
    <div class="flex flex-wrap items-center gap-1.5 text-xs">
        <span class="grid h-6 min-w-6 place-items-center rounded-md bg-brand px-1.5 font-bold text-brand-ink">{{ $number }}</span>
        @if ($showTopic && $question->topic)
            <span class="rounded-full bg-brand-soft px-2 py-0.5 font-semibold text-brand dark:text-teal-200">{{ $question->topic->displayName() }}</span>
        @endif
        <span class="rounded-full bg-surface-muted px-2 py-0.5 font-semibold text-ink-muted">{{ __('cse::ui.bank.levels.'.$question->level) }}</span>
        @if ($question->kind === 'past')
            <span class="rounded-full bg-accent-soft px-2 py-0.5 font-semibold text-accent-ink">{{ collect([$question->year, $question->exam])->filter()->implode(' · ') ?: __('cse::ui.bank.kinds.past') }}</span>
        @endif
        <span class="ms-auto flex items-center">
            <button type="button" x-show="choice !== null" x-cloak x-on:click="retry()"
                    class="inline-flex min-h-8 cursor-pointer items-center rounded-lg px-2 font-semibold text-ink-muted hover:bg-surface-muted">{{ __('cse::ui.bank.try_again') }}</button>
            <button type="button" x-on:click="$store.bookmarks.toggle({{ $question->id }})"
                    x-bind:aria-pressed="$store.bookmarks.has({{ $question->id }}).toString()"
                    class="grid size-8 cursor-pointer place-items-center rounded-lg text-ink-subtle hover:bg-surface-muted hover:text-ink"
                    x-bind:class="$store.bookmarks.has({{ $question->id }}) && 'text-accent'">
                <span class="sr-only">{{ __('cse::ui.bank.bookmark') }}</span>
                <svg class="size-4" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"
                     x-bind:fill="$store.bookmarks.has({{ $question->id }}) ? 'currentColor' : 'none'" fill="none"><path d="M6 3h12v18l-6-4-6 4z"/></svg>
            </button>
            @if ($mode !== 'exam')
                <a href="{{ route('cse.panel.questions.edit', $question) }}" title="{{ __('cse::ui.panel.question.title') }}"
                   class="grid size-8 place-items-center rounded-lg text-ink-subtle hover:bg-surface-muted hover:text-ink">
                    <span class="sr-only">{{ __('cse::ui.panel.question.title') }}</span>
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16zM14 6l4 4"/></svg>
                </a>
            @endif
        </span>
    </div>

    <div class="cse-prose mt-3 font-semibold text-ink">{!! $question->questionHtml() !!}</div>

    <ul class="mt-3 grid gap-2 {{ collect($question->options)->every(fn ($option) => mb_strlen((string) $option) <= 24) ? 'sm:grid-cols-2' : '' }}">
        @foreach ($question->options as $index => $option)
            <li>
                <button type="button" x-on:click="pick({{ $index }})" x-bind:disabled="choice !== null"
                        class="flex min-h-11 w-full cursor-pointer items-center gap-2.5 rounded-xl border px-3 py-2 text-start text-sm transition-colors disabled:cursor-default"
                        x-bind:class="optionClass({{ $index }})">
                    <span class="grid size-6 shrink-0 place-items-center rounded-full bg-surface-muted text-xs font-bold text-ink-muted">{{ chr(65 + $index) }}</span>
                    <span class="min-w-0 break-words">{!! $question->optionHtml($index) !!}</span>
                </button>
            </li>
        @endforeach
    </ul>

    <div x-show="choice !== null" x-cloak class="mt-3 rounded-xl bg-surface-muted p-3 text-sm">
        <p class="font-bold" x-bind:class="choice === answer ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'"
           x-text="choice === answer ? @js(__('cse::ui.bank.correct')) : @js(__('cse::ui.bank.wrong'))"></p>
        <p class="mt-1 text-ink-muted">{{ __('cse::ui.bank.answer') }}: <span class="font-semibold text-ink">{{ chr(65 + $question->answer) }}</span></p>
        @if ($question->explanation)
            <div class="cse-prose mt-2 text-ink-muted">{!! $question->explanationHtml() !!}</div>
        @endif
        @if ($question->source_url)
            <p class="mt-2 text-xs text-ink-subtle"><a href="{{ $question->source_url }}" target="_blank" rel="noopener" class="hover:underline">{{ __('cse::ui.archive.source') }}: {{ $question->source }}</a></p>
        @endif
    </div>
</article>
