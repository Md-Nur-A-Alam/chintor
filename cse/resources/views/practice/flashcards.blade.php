{{--
    Flashcards for answers spoken or written out (viva, short, written,
    numerical): one card at a time, turn it, mark it known or not.
    Space/Enter turns the card, the arrow keys move between cards.
--}}
<x-cse::layout :title="__('cse::ui.flash.title')">
    <h1 class="text-2xl font-bold text-ink sm:text-3xl">{{ __('cse::ui.flash.title') }}</h1>
    <p class="mt-2 max-w-3xl text-ink-muted">{{ __('cse::ui.flash.subtitle') }}</p>

    <nav class="mt-4 flex flex-wrap gap-2" aria-label="{{ __('cse::ui.flash.types') }}">
        <a href="{{ route('cse.flashcards') }}" @class(['inline-flex min-h-10 items-center rounded-full px-4 text-sm font-semibold ring-1', 'bg-brand text-brand-ink ring-brand' => $type === null, 'bg-surface text-ink-muted ring-line hover:text-ink' => $type !== null])>{{ __('cse::ui.bank.all') }} · {{ array_sum($counts) }}</a>
        @foreach (\Cse\Http\Controllers\PracticeController::FLASH_TYPES as $option)
            <a href="{{ route('cse.flashcards', ['type' => $option]) }}" @class(['inline-flex min-h-10 items-center rounded-full px-4 text-sm font-semibold ring-1', 'bg-brand text-brand-ink ring-brand' => $type === $option, 'bg-surface text-ink-muted ring-line hover:text-ink' => $type !== $option])>{{ __("cse::ui.learn.types.$option") }} · {{ $counts[$option] ?? 0 }}</a>
        @endforeach
    </nav>

    @if ($cards->isEmpty())
        <p class="mt-6 text-ink-muted">{{ __('cse::ui.flash.empty') }}</p>
    @else
        <div class="mt-6 grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]"
             x-data="cseFlashcards({ ids: @js($cards->pluck('id')->values()) })" x-on:keydown.window="keys($event)">
            <div>
                <div class="mb-3 flex items-center justify-between text-sm text-ink-muted">
                    <span class="font-semibold tabular-nums"><span x-text="index + 1">1</span> / {{ $cards->count() }}</span>
                    <span>{{ __('cse::ui.flash.keys') }}</span>
                </div>
                <div class="h-1.5 rounded-full bg-surface-muted"><div class="h-1.5 rounded-full bg-accent transition-[width]" x-bind:style="`width: ${(index + 1) / ids.length * 100}%`"></div></div>

                @foreach ($cards as $card)
                    <article x-show="current === {{ $card->id }}" @if (! $loop->first) x-cloak @endif
                             class="mt-4 min-h-80 rounded-card border border-line bg-surface p-6 shadow-card sm:p-8">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="rounded-full bg-brand-soft px-2 py-0.5 font-semibold text-brand dark:text-teal-200">{{ __("cse::ui.learn.types.{$card->type}") }}</span>
                            <a href="{{ route('cse.learn.show', [$card->lesson->subject, $card->lesson->slug]) }}" class="truncate text-ink-subtle hover:underline">{{ $card->lesson->title }}</a>
                            <span x-show="$store.done.has('f{{ $card->id }}')" class="ms-auto rounded-full bg-emerald-500/15 px-2 py-0.5 font-semibold text-emerald-700 dark:text-emerald-300">{{ __('cse::ui.flash.known') }}</span>
                        </div>
                        <div class="cse-prose mt-4 text-lg font-semibold text-ink">{!! $card->questionHtml() !!}</div>
                        <div x-show="flipped" x-cloak class="cse-prose mt-5 border-t border-line pt-5 text-ink-muted">{!! $card->answerHtml() !!}</div>
                    </article>
                @endforeach

                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <button type="button" x-on:click="previous()" class="min-h-12 cursor-pointer rounded-xl border border-line bg-surface font-semibold text-ink-muted hover:bg-surface-muted">← {{ __('cse::ui.flash.previous') }}</button>
                    <button type="button" x-on:click="flipped = ! flipped" class="min-h-12 cursor-pointer rounded-xl bg-brand font-semibold text-brand-ink hover:opacity-90" x-text="flipped ? @js(__('cse::ui.flash.hide')) : @js(__('cse::ui.flash.show'))">{{ __('cse::ui.flash.show') }}</button>
                    <button type="button" x-on:click="mark(false)" class="min-h-12 cursor-pointer rounded-xl border border-rose-500/40 bg-rose-500/10 font-semibold text-rose-700 hover:bg-rose-500/20 dark:text-rose-300">{{ __('cse::ui.flash.again') }}</button>
                    <button type="button" x-on:click="mark(true)" class="min-h-12 cursor-pointer rounded-xl border border-emerald-500/40 bg-emerald-500/10 font-semibold text-emerald-700 hover:bg-emerald-500/20 dark:text-emerald-300">{{ __('cse::ui.flash.got_it') }}</button>
                </div>
            </div>

            <aside class="rounded-card border border-line bg-surface p-4 shadow-card xl:sticky xl:top-20">
                <h2 class="font-bold text-ink">{{ __('cse::ui.flash.progress') }}</h2>
                <p class="mt-1 text-sm text-ink-muted">{{ __('cse::ui.flash.known_count') }}: <span class="font-bold tabular-nums text-ink" x-text="ids.filter((id) => $store.done.has('f' + id)).length">0</span> / {{ $cards->count() }}</p>
                <div class="mt-3 grid grid-cols-10 gap-1">
                    @foreach ($cards as $card)
                        <button type="button" x-on:click="index = {{ $loop->index }}; flipped = false" title="{{ $loop->iteration }}"
                                class="aspect-square cursor-pointer rounded-sm"
                                x-bind:class="current === {{ $card->id }} ? 'bg-accent' : ($store.done.has('f{{ $card->id }}') ? 'bg-teal-500 dark:bg-teal-400' : 'bg-surface-muted hover:bg-line')">
                            <span class="sr-only">{{ $loop->iteration }}</span>
                        </button>
                    @endforeach
                </div>
            </aside>
        </div>
    @endif
</x-cse::layout>
