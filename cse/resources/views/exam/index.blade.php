{{-- Mock exam: set one up (topics, size, time, negative marking, source) and see past results. --}}
@php
    $radio = 'peer sr-only';
    $pill = 'flex min-h-11 cursor-pointer items-center justify-center rounded-xl border border-line px-3 text-sm font-semibold text-ink-muted peer-checked:border-brand peer-checked:bg-brand peer-checked:text-brand-ink peer-focus-visible:ring-2 peer-focus-visible:ring-focus/40 hover:bg-surface-muted';
@endphp
<x-cse::layout :title="__('cse::ui.exam.title')">
    <h1 class="text-2xl font-bold text-ink sm:text-3xl">{{ __('cse::ui.exam.title') }}</h1>
    <p class="mt-2 max-w-3xl text-ink-muted">{{ __('cse::ui.exam.subtitle') }}</p>

    @if ($open)
        <a href="{{ route('cse.exam.show', $open) }}" class="mt-5 flex items-center justify-between gap-3 rounded-card bg-accent-soft p-4 font-semibold text-accent-ink ring-1 ring-accent/30">
            {{ __('cse::ui.exam.resume', ['count' => count($open->questions)]) }}
            <span>→</span>
        </a>
    @endif

    <div class="mt-6 grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_24rem]">
        <form method="POST" action="{{ route('cse.exam.store') }}" class="rounded-card border border-line bg-surface p-5 shadow-card sm:p-6"
              x-data="{ size: {{ old('size', 50) }}, minutes: {{ old('minutes', 45) }} }">
            @csrf
            <fieldset>
                <legend class="text-sm font-bold text-ink">{{ __('cse::ui.exam.size') }}</legend>
                <div class="mt-2 grid grid-cols-3 gap-2">
                    @foreach (\Cse\Models\Exam::SIZES as $size)
                        <label><input type="radio" name="size" value="{{ $size }}" class="{{ $radio }}" x-model.number="size" x-on:change="minutes = Math.round(size * 0.9)" @checked((int) old('size', 50) === $size)><span class="{{ $pill }}">{{ $size }}</span></label>
                    @endforeach
                </div>
            </fieldset>

            <label class="mt-5 block">
                <span class="text-sm font-bold text-ink">{{ __('cse::ui.exam.minutes') }}: <span class="tabular-nums" x-text="minutes">45</span></span>
                <input type="range" name="minutes" min="5" max="180" step="5" x-model.number="minutes" class="mt-2 w-full accent-teal-700">
            </label>

            <fieldset class="mt-5">
                <legend class="text-sm font-bold text-ink">{{ __('cse::ui.exam.negative') }}</legend>
                <div class="mt-2 grid grid-cols-3 gap-2">
                    @foreach (\Cse\Models\Exam::NEGATIVE as $negative)
                        <label><input type="radio" name="negative" value="{{ $negative }}" class="{{ $radio }}" @checked(old('negative', '0.25') === $negative)><span class="{{ $pill }}">{{ $negative === '0' ? __('cse::ui.exam.none') : '−'.$negative }}</span></label>
                    @endforeach
                </div>
            </fieldset>

            <fieldset class="mt-5">
                <legend class="text-sm font-bold text-ink">{{ __('cse::ui.exam.source') }}</legend>
                <div class="mt-2 grid gap-2 sm:grid-cols-3">
                    @foreach (array_keys(\Cse\Models\Exam::SOURCES) as $source)
                        <label><input type="radio" name="source" value="{{ $source }}" class="{{ $radio }}" @checked(old('source', 'real') === $source)><span class="{{ $pill }} text-center">{{ __("cse::ui.exam.sources.$source") }}</span></label>
                    @endforeach
                </div>
            </fieldset>

            <fieldset class="mt-5" x-data="{ all: true }">
                <legend class="text-sm font-bold text-ink">{{ __('cse::ui.exam.topics') }}</legend>
                <p class="text-xs text-ink-subtle">{{ __('cse::ui.exam.topics_hint') }}</p>
                <div class="mt-2 grid gap-1.5 sm:grid-cols-2 2xl:grid-cols-3">
                    @foreach ($topics as $topic)
                        <label class="flex min-h-10 cursor-pointer items-center gap-2 rounded-lg px-2 text-sm text-ink hover:bg-surface-muted">
                            <input type="checkbox" name="topics[]" value="{{ $topic->slug }}" class="size-4 accent-teal-700" @checked(in_array($topic->slug, old('topics', []), true))>
                            <span class="min-w-0 flex-1 truncate">{{ $topic->displayName() }}</span>
                            <span class="text-xs text-ink-subtle" title="{{ __('cse::ui.bank.weight') }}">{{ str_repeat('●', $topic->weight) }}</span>
                        </label>
                    @endforeach
                </div>
                @error('topics')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
            </fieldset>

            <button type="submit" class="mt-6 inline-flex min-h-12 w-full cursor-pointer items-center justify-center rounded-xl bg-accent px-6 font-semibold text-on-accent shadow-glow hover:bg-accent-hover sm:w-auto">{{ __('cse::ui.exam.start') }}</button>
        </form>

        <section class="rounded-card border border-line bg-surface p-5 shadow-card xl:sticky xl:top-20">
            <h2 class="text-lg font-bold text-ink">{{ __('cse::ui.exam.history') }}</h2>
            @forelse ($history as $past)
                <a href="{{ route('cse.exam.result', $past) }}" class="mt-3 flex items-center gap-3 rounded-xl p-2 hover:bg-surface-muted">
                    <span @class(['grid size-12 shrink-0 place-items-center rounded-xl text-sm font-bold tabular-nums', 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' => $past->percent() >= 70, 'bg-accent-soft text-accent-ink' => $past->percent() >= 50 && $past->percent() < 70, 'bg-rose-500/15 text-rose-700 dark:text-rose-300' => $past->percent() < 50])>{{ $past->percent() }}%</span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-ink">{{ rtrim(rtrim(number_format($past->score, 2), '0'), '.') }} / {{ count($past->questions) }}</span>
                        <span class="block text-xs text-ink-subtle">{{ $past->finished_at->translatedFormat('j M Y, g:i a') }}</span>
                    </span>
                </a>
            @empty
                <p class="mt-3 text-sm text-ink-muted">{{ __('cse::ui.exam.no_history') }}</p>
            @endforelse
        </section>
    </div>
</x-cse::layout>
