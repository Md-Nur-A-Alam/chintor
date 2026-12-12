{{--
    Topic practice. Wide screens: a sticky filter rail (topic, status, level,
    kind) beside masonry columns of questions; phones: the filters fold away.
    The strip on top shows this page's score as answers come in.
--}}
@php
    $filterLink = fn (array $change): string => route('cse.bank.practice', [$topic, ...array_filter(array_merge(['level' => $level, 'kind' => $kind, 'status' => $status], $change), fn ($value): bool => $value !== null)]);
    $chip = fn (bool $active): string => 'flex min-h-9 items-center justify-between gap-2 rounded-lg px-2.5 text-sm '.($active ? 'bg-brand text-brand-ink font-semibold' : 'text-ink-muted hover:bg-surface-muted hover:text-ink');
    $coverage = $topicTotal ? (int) round($answered / $topicTotal * 100) : 0;
@endphp
<x-cse::layout :title="$topic->displayName().' · '.__('cse::ui.bank.practice')">
    <a href="{{ route('cse.bank.topic', $topic) }}" class="text-sm font-semibold text-ink-muted hover:underline">← {{ __('cse::ui.bank.back') }}</a>

    <div class="mt-2 flex flex-wrap items-end justify-between gap-4">
        <h1 class="text-2xl font-bold text-ink sm:text-3xl">{{ $topic->displayName() }}</h1>
        <dl class="flex flex-wrap gap-2 text-sm">
            <div class="rounded-xl border border-line bg-surface px-3 py-1.5">
                <dt class="text-xs text-ink-subtle">{{ __('cse::ui.bank.coverage') }}</dt>
                <dd class="font-bold tabular-nums text-ink">{{ number_format($answered) }} / {{ number_format($topicTotal) }} <span class="font-semibold text-ink-subtle">({{ $coverage }}%)</span></dd>
            </div>
            <div class="rounded-xl border border-line bg-surface px-3 py-1.5">
                <dt class="text-xs text-ink-subtle">{{ __('cse::ui.today.accuracy') }}</dt>
                <dd class="font-bold tabular-nums text-ink">{{ $record ? $record['accuracy'].'%' : '—' }}</dd>
            </div>
            <div class="rounded-xl border border-line bg-surface px-3 py-1.5" x-data>
                <dt class="text-xs text-ink-subtle">{{ __('cse::ui.bank.this_page') }}</dt>
                <dd class="font-bold tabular-nums text-ink"><span x-text="$store.study.correct">0</span> / <span x-text="$store.study.answered">0</span></dd>
            </div>
        </dl>
    </div>

    <div class="mt-5 grid items-start gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        <aside class="lg:sticky lg:top-20" x-data="{ open: false }">
            <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open.toString()"
                    class="flex min-h-11 w-full cursor-pointer items-center justify-between rounded-xl border border-line bg-surface px-4 text-sm font-semibold text-ink lg:hidden">
                {{ __('cse::ui.bank.filters') }}
                <svg class="size-4 transition-transform" x-bind:class="open && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
            </button>
            <div class="mt-2 hidden space-y-4 rounded-card border border-line bg-surface p-3 shadow-card lg:mt-0 lg:block lg:max-h-[calc(100dvh-6rem)] lg:overflow-y-auto" x-bind:class="open && '!block'">
                <div>
                    <p class="mb-1 px-2.5 text-xs font-semibold tracking-wide text-ink-subtle">{{ __('cse::ui.bank.status') }}</p>
                    @foreach ([null => 'all', 'new' => 'new', 'wrong' => 'wrong', 'saved' => 'saved'] as $value => $label)
                        <a href="{{ $filterLink(['status' => $value ?: null]) }}" class="{{ $chip($status === ($value ?: null)) }}">{{ __("cse::ui.bank.statuses.$label") }}</a>
                    @endforeach
                </div>
                <div>
                    <p class="mb-1 px-2.5 text-xs font-semibold tracking-wide text-ink-subtle">{{ __('cse::ui.bank.level') }}</p>
                    <a href="{{ $filterLink(['level' => null]) }}" class="{{ $chip($level === null) }}">{{ __('cse::ui.bank.all') }}</a>
                    @foreach ([1, 2, 3] as $option)
                        <a href="{{ $filterLink(['level' => $option]) }}" class="{{ $chip($level === $option) }}">{{ __("cse::ui.bank.levels.$option") }}</a>
                    @endforeach
                </div>
                <div>
                    <p class="mb-1 px-2.5 text-xs font-semibold tracking-wide text-ink-subtle">{{ __('cse::ui.bank.kind') }}</p>
                    <a href="{{ $filterLink(['kind' => null]) }}" class="{{ $chip($kind === null) }}">{{ __('cse::ui.bank.all') }}</a>
                    @foreach (\Cse\Models\Question::KINDS as $option)
                        <a href="{{ $filterLink(['kind' => $option]) }}" class="{{ $chip($kind === $option) }}">{{ __("cse::ui.bank.kinds.$option") }}</a>
                    @endforeach
                </div>
                <div>
                    <p class="mb-1 px-2.5 text-xs font-semibold tracking-wide text-ink-subtle">{{ __('cse::ui.bank.other_topics') }}</p>
                    <div class="max-h-60 overflow-y-auto">
                        @foreach ($topics as $other)
                            <a href="{{ route('cse.bank.practice', $other) }}" class="{{ $chip($other->is($topic)) }}"><span class="truncate">{{ $other->displayName() }}</span></a>
                        @endforeach
                    </div>
                </div>
                <p class="border-t border-line px-2.5 pt-3 text-xs text-ink-subtle">{{ __('cse::ui.bank.keys_hint') }}</p>
            </div>
        </aside>

        <div class="min-w-0">
            @if ($single)
                <p class="mb-3 flex flex-wrap items-center gap-2 rounded-xl bg-brand-soft px-4 py-2 text-sm text-ink">
                    {{ __('cse::ui.bank.single') }}
                    <a href="{{ route('cse.bank.practice', $topic) }}" class="font-semibold text-brand underline dark:text-teal-200">{{ __('cse::ui.bank.show_all') }}</a>
                </p>
            @else
                <p class="mb-3 text-sm font-semibold text-ink-muted">{{ __('cse::ui.bank.questions', ['count' => number_format($questions->total())]) }}</p>
            @endif
            <div class="columns-1 gap-4 md:columns-3 lg:columns-2 xl:columns-3 2xl:columns-4 [&>*]:mb-4 [&>*]:break-inside-avoid">
                @forelse ($questions as $question)
                    <x-cse::question-card :question="$question" :number="$questions->firstItem() + $loop->index" />
                @empty
                    <p class="text-ink-muted">{{ $status ? __("cse::ui.bank.empty_status.$status") : __('cse::ui.bank.empty') }}</p>
                @endforelse
            </div>

            <x-cse::pager :paginator="$questions" />
        </div>
    </div>
</x-cse::layout>
