{{--
    Revision queue (spaced repetition): questions answered wrongly come back
    after 1, 3, 7 and 21 days. Each card starts unanswered; a right answer
    moves it up a box, a wrong one sends it back to box 1.
--}}
<x-cse::layout :title="__('cse::ui.review.title')">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-ink sm:text-3xl">{{ __('cse::ui.review.title') }}</h1>
            <p class="mt-2 max-w-3xl text-ink-muted">{{ __('cse::ui.review.subtitle') }}</p>
        </div>
        <dl class="flex flex-wrap gap-2 text-sm">
            <div class="rounded-xl border border-line bg-surface px-3 py-1.5">
                <dt class="text-xs text-ink-subtle">{{ __('cse::ui.review.due_now') }}</dt>
                <dd class="font-bold tabular-nums text-accent-ink" x-data x-text="$store.study.due">{{ $dueTotal }}</dd>
            </div>
            <div class="rounded-xl border border-line bg-surface px-3 py-1.5">
                <dt class="text-xs text-ink-subtle">{{ __('cse::ui.review.in_queue') }}</dt>
                <dd class="font-bold tabular-nums text-ink">{{ $queued }}</dd>
            </div>
            <div class="rounded-xl border border-line bg-surface px-3 py-1.5" x-data>
                <dt class="text-xs text-ink-subtle">{{ __('cse::ui.bank.this_page') }}</dt>
                <dd class="font-bold tabular-nums text-ink"><span x-text="$store.study.correct">0</span> / <span x-text="$store.study.answered">0</span></dd>
            </div>
        </dl>
    </div>

    {{-- The queue by box: how far each question is from being learnt. --}}
    <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach (\Cse\Models\Review::BOX_DAYS as $box => $days)
            <div class="rounded-card border border-line bg-surface p-3 shadow-card">
                <p class="text-xs font-semibold text-ink-subtle">{{ __('cse::ui.review.box', ['box' => $box, 'days' => $days]) }}</p>
                <p class="mt-1 text-2xl font-bold tabular-nums text-ink">{{ $boxes[$box] ?? 0 }}</p>
                <div class="mt-2 flex gap-0.5" aria-hidden="true">
                    @foreach (\Cse\Models\Review::BOX_DAYS as $step => $unused)
                        <span class="h-1.5 flex-1 rounded-full {{ $step <= $box ? 'bg-teal-500 dark:bg-teal-400' : 'bg-surface-muted' }}"></span>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    @if ($items->isEmpty())
        <div class="mt-6 rounded-card border border-dashed border-line-strong bg-surface p-8 text-center">
            <p class="text-lg font-bold text-ink">{{ __('cse::ui.review.empty') }}</p>
            <p class="mx-auto mt-2 max-w-xl text-ink-muted">{{ __('cse::ui.review.empty_sub') }}</p>
            @if ($upcoming->isNotEmpty())
                <ul class="mx-auto mt-4 flex max-w-xl flex-wrap justify-center gap-2 text-sm">
                    @foreach ($upcoming as $day)
                        <li class="rounded-full bg-surface-muted px-3 py-1 text-ink-muted">{{ \Illuminate\Support\Carbon::parse($day->due_on)->translatedFormat('j M') }}: <span class="font-semibold text-ink">{{ $day->total }}</span></li>
                    @endforeach
                </ul>
            @endif
            <div class="mt-5 flex flex-wrap justify-center gap-2">
                <a href="{{ route('cse.exam') }}" class="inline-flex min-h-11 items-center rounded-xl bg-accent px-5 font-semibold text-on-accent hover:bg-accent-hover">{{ __('cse::ui.today.mock_exam') }}</a>
                <a href="{{ route('cse.bank') }}" class="inline-flex min-h-11 items-center rounded-xl border border-line px-5 font-semibold text-ink hover:bg-surface-muted">{{ __('cse::ui.nav.bank') }}</a>
            </div>
        </div>
    @else
        <div class="mt-6 columns-1 gap-4 md:columns-3 xl:columns-4 [&>*]:mb-4 [&>*]:break-inside-avoid">
            @foreach ($items as $item)
                @if ($item['type'] === 'bank')
                    <x-cse::question-card :question="$item['question']" :number="$loop->iteration" fresh mode="review" show-topic />
                @else
                    <x-cse::lesson-question :question="$item['question']" :number="$loop->iteration" fresh mode="review" />
                @endif
            @endforeach
        </div>
        @if ($dueTotal > $items->count())
            <p class="mt-2 text-center text-sm text-ink-muted">{{ __('cse::ui.review.more', ['count' => $dueTotal - $items->count()]) }}</p>
            <div class="mt-3 text-center"><a href="{{ route('cse.review') }}" class="inline-flex min-h-11 items-center rounded-xl bg-brand px-5 font-semibold text-brand-ink hover:opacity-90">{{ __('cse::ui.review.next_batch') }}</a></div>
        @endif
    @endif
</x-cse::layout>
