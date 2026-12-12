{{-- A lesson practice question: choices are marked right or wrong; every other kind reveals a model answer. --}}
@props(['question', 'number'])
<article class="rounded-card border border-line bg-surface p-4 shadow-card sm:p-5"
         x-data="{ key: @js('l'.$question->id), answer: {{ $question->isChoice() ? $question->answerIndex() : -1 }}, shown: false, get choice() { return $store.progress.answers[this.key] ?? null }, pick(index) { if (this.choice === null) { $store.progress.record(this.key, index) } } }">
    <div class="flex flex-wrap items-center gap-2 text-xs">
        <span class="grid h-6 min-w-6 place-items-center rounded-md bg-brand px-1.5 font-bold text-brand-ink">{{ $number }}</span>
        <span class="rounded-full bg-surface-muted px-2 py-0.5 font-semibold text-ink-muted">{{ __('cse::ui.bank.levels.'.$question->level) }}</span>
        @if ($question->marks)<span class="rounded-full bg-accent-soft px-2 py-0.5 font-semibold text-accent-ink">{{ __('cse::ui.learn.marks', ['count' => $question->marks]) }}</span>@endif
        @if ($question->isChoice())
            <button type="button" x-show="choice !== null" x-cloak x-on:click="$store.progress.forget(key)" class="ms-auto inline-flex min-h-8 items-center rounded-lg px-2 font-semibold text-ink-muted hover:bg-surface-muted">{{ __('cse::ui.bank.try_again') }}</button>
        @endif
    </div>

    <div class="cse-prose mt-3 font-semibold text-ink">{!! $question->questionHtml() !!}</div>

    @if ($question->isChoice())
        <ul class="mt-3 grid gap-2 {{ $question->type === 'truefalse' ? 'sm:grid-cols-2' : '' }}">
            @foreach ($question->choices() as $index => $label)
                <li>
                    <button type="button" x-on:click="pick({{ $index }})" x-bind:disabled="choice !== null"
                            class="flex min-h-11 w-full items-center gap-2.5 rounded-xl border px-3 py-2 text-start text-sm transition-colors disabled:cursor-default"
                            x-bind:class="choice === null
                                ? 'border-line bg-surface text-ink hover:border-line-strong hover:bg-surface-muted'
                                : (answer === {{ $index }}
                                    ? 'border-emerald-500 bg-emerald-500/10 text-ink'
                                    : (choice === {{ $index }} ? 'border-rose-500 bg-rose-500/10 text-ink' : 'border-line bg-surface text-ink-muted'))">
                        <span class="grid size-6 shrink-0 place-items-center rounded-full bg-surface-muted text-xs font-bold text-ink-muted">{{ chr(65 + $index) }}</span>
                        <span class="min-w-0 break-words">{!! $question->type === 'truefalse' ? e(__('cse::ui.learn.'.($index === 0 ? 'true' : 'false'))) : $question->choiceHtml($index) !!}</span>
                    </button>
                </li>
            @endforeach
        </ul>

        <div x-show="choice !== null" x-cloak class="mt-3 rounded-xl bg-surface-muted p-3 text-sm">
            <p class="font-bold" x-bind:class="choice === answer ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'"
               x-text="choice === answer ? @js(__('cse::ui.bank.correct')) : @js(__('cse::ui.bank.wrong'))"></p>
            @if ($question->explanation)<div class="cse-prose mt-2 text-ink-muted">{!! $question->answerHtml() !!}</div>@endif
        </div>
    @else
        <button type="button" x-on:click="shown = ! shown" x-bind:aria-expanded="shown"
                class="mt-3 inline-flex min-h-10 items-center rounded-xl border border-line px-4 text-sm font-semibold text-ink-muted hover:bg-surface-muted"
                x-text="shown ? @js(__('cse::ui.learn.hide_answer')) : @js(__('cse::ui.learn.show_answer'))"></button>
        <div x-show="shown" x-cloak class="cse-prose mt-3 rounded-xl bg-surface-muted p-3 text-sm text-ink-muted">{!! $question->answerHtml() !!}</div>
    @endif
</article>
