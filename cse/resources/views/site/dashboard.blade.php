{{--
    "Today": the owner's study command centre. Top row: what needs doing
    now (next deadline, today's goal, streak, revision due, accuracy);
    middle: where to pick up, what is coming, what is weak; bottom: a year
    of study as a heatmap and the lecturer market in one line.
--}}
@php
    $months = __('cse::ui.months');
    $hour = (int) now()->format('G');
    $greeting = match (true) {
        $hour < 12 => __('cse::ui.today.morning'),
        $hour < 17 => __('cse::ui.today.afternoon'),
        default => __('cse::ui.today.evening'),
    };
    $goalPercent = min(100, (int) round($study['today'] / $study['goal'] * 100));
    $ring = 2 * M_PI * 42;
    $heatLevel = function (int $count) use ($study): string {
        if ($count === 0) {
            return 'bg-surface-muted';
        }

        return match ((int) ceil($count / $study['heatmap_max'] * 4)) {
            1 => 'bg-teal-200 dark:bg-teal-800',
            2 => 'bg-teal-400 dark:bg-teal-600',
            3 => 'bg-teal-600 dark:bg-teal-400',
            default => 'bg-teal-800 dark:bg-teal-200',
        };
    };
    $tile = 'rounded-card border border-line bg-surface p-5 shadow-card';
@endphp
<x-cse::layout :title="__('cse::ui.today.title')">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-ink-subtle">{{ $today->translatedFormat('l, j F Y') }}</p>
            <h1 class="mt-1 text-2xl font-bold text-ink sm:text-3xl">{{ $greeting }}, {{ auth('cse')->user()->name }}</h1>
        </div>
        @if (session('status'))
            <p class="rounded-full bg-brand-soft px-3 py-1 text-sm font-semibold text-brand dark:text-teal-200" role="status">{{ session('status') }}</p>
        @endif
    </div>

    {{-- Row 1: what needs doing now. --}}
    <div class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-4 xl:grid-cols-12">
        <section class="col-span-2 flex flex-col rounded-card bg-brand p-5 text-brand-ink shadow-card md:col-span-4 xl:col-span-4">
            <h2 class="text-sm font-semibold text-brand-ink/75">{{ __('cse::ui.today.next_deadline') }}</h2>
            @if ($next)
                <p class="mt-2 flex items-baseline gap-2">
                    <span class="text-5xl font-bold tabular-nums leading-none">{{ $next['days'] }}</span>
                    <span class="text-lg font-semibold">{{ trans_choice('cse::ui.today.days', $next['days']) }}</span>
                </p>
                <p class="mt-3 line-clamp-2 font-semibold">{{ $next['label'] }}</p>
                <p class="mt-1 text-sm text-brand-ink/75">
                    {{ match ($next['kind']) { 'job' => __('cse::ui.dashboard.job_deadline'), 'event' => __('cse::ui.panel.events.kinds.'.$next['type']), default => __('cse::ui.dashboard.msc_window') } }}
                    · {{ $next['date']->translatedFormat('j M Y') }}
                    @if ($next['confidence']) · {{ __('cse::ui.dashboard.expected') }} @endif
                </p>
                @if ($next['url'])
                    <div class="mt-auto pt-4">
                        <a href="{{ $next['url'] }}" target="_blank" rel="noopener" class="inline-flex min-h-10 items-center rounded-xl bg-white/15 px-4 text-sm font-semibold hover:bg-white/25">{{ __('cse::ui.today.open_circular') }} ↗</a>
                    </div>
                @endif
            @else
                <p class="mt-3 text-brand-ink/80">{{ __('cse::ui.dashboard.timeline_empty') }}</p>
            @endif
        </section>

        <section class="{{ $tile }} col-span-2 flex items-center gap-4 xl:col-span-3" x-data="{ editing: false }">
            <div class="relative size-24 shrink-0">
                <svg viewBox="0 0 100 100" class="size-24 -rotate-90" aria-hidden="true">
                    <circle cx="50" cy="50" r="42" fill="none" stroke-width="10" class="stroke-surface-muted" />
                    <circle cx="50" cy="50" r="42" fill="none" stroke-width="10" stroke-linecap="round"
                            class="{{ $goalPercent >= 100 ? 'stroke-emerald-500' : 'stroke-accent' }}"
                            stroke-dasharray="{{ $ring }}" stroke-dashoffset="{{ $ring * (1 - $goalPercent / 100) }}" />
                </svg>
                <span class="absolute inset-0 grid place-items-center text-lg font-bold tabular-nums text-ink">{{ $goalPercent }}%</span>
            </div>
            <div class="min-w-0">
                <h2 class="text-sm font-semibold text-ink-muted">{{ __('cse::ui.today.goal') }}</h2>
                <p class="mt-1 text-2xl font-bold tabular-nums text-ink">{{ $study['today'] }}<span class="text-base font-semibold text-ink-subtle"> / {{ $study['goal'] }}</span></p>
                <p class="text-xs text-ink-subtle">{{ $goalPercent >= 100 ? __('cse::ui.today.goal_done') : __('cse::ui.today.goal_left', ['count' => $study['goal'] - $study['today']]) }}</p>
                <button type="button" x-on:click="editing = ! editing" x-show="! editing" class="mt-1 cursor-pointer text-xs font-semibold text-accent-ink hover:underline">{{ __('cse::ui.today.change_goal') }}</button>
                <form method="POST" action="{{ route('cse.settings.goal') }}" x-show="editing" x-cloak class="mt-1 flex items-center gap-1.5">
                    @csrf
                    @method('PUT')
                    <label class="sr-only" for="daily_goal">{{ __('cse::ui.today.goal') }}</label>
                    <input id="daily_goal" type="number" name="daily_goal" min="5" max="500" value="{{ $study['goal'] }}" class="h-9 w-20 rounded-lg border border-line bg-surface px-2 text-sm text-ink">
                    <button type="submit" class="h-9 cursor-pointer rounded-lg bg-brand px-3 text-xs font-semibold text-brand-ink">{{ __('cse::ui.today.save') }}</button>
                </form>
                @error('daily_goal')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
        </section>

        <section class="{{ $tile }} xl:col-span-2">
            <h2 class="flex items-center gap-1.5 text-sm font-semibold text-ink-muted">
                <svg class="size-4 text-accent" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2c1 3.5 5 5.5 5 10a5 5 0 01-10 0c0-2 1-3.5 2-4.5 0 2 1 3 2 3 0-3-1-5.5 1-8.5z"/></svg>
                {{ __('cse::ui.today.streak') }}
            </h2>
            <p class="mt-2 text-3xl font-bold tabular-nums text-ink">{{ $study['streak'] }}</p>
            <p class="text-xs text-ink-subtle">{{ __('cse::ui.today.best_streak', ['count' => $study['best_streak']]) }}</p>
        </section>

        <a href="{{ route('cse.review') }}" class="{{ $tile }} group transition-colors hover:border-line-strong xl:col-span-2">
            <h2 class="text-sm font-semibold text-ink-muted">{{ __('cse::ui.today.due') }}</h2>
            <p class="mt-2 text-3xl font-bold tabular-nums {{ $study['due'] > 0 ? 'text-accent-ink' : 'text-ink' }}">{{ $study['due'] }}</p>
            <p class="text-xs font-semibold text-ink-subtle group-hover:text-ink">{{ $study['due'] > 0 ? __('cse::ui.today.start_review') : __('cse::ui.today.nothing_due') }} →</p>
        </a>

        <section class="{{ $tile }} col-span-2 md:col-span-2 xl:col-span-1 xl:px-4">
            <h2 class="text-sm font-semibold text-ink-muted">{{ __('cse::ui.today.accuracy') }}</h2>
            <p class="mt-2 text-3xl font-bold tabular-nums text-ink">{{ $study['accuracy'] !== null ? $study['accuracy'].'%' : '—' }}</p>
            <p class="text-xs text-ink-subtle">{{ __('cse::ui.today.last_30', ['value' => $study['accuracy_30'] !== null ? $study['accuracy_30'].'%' : '—']) }}</p>
        </section>
    </div>

    {{-- Row 2: pick up, coming up, weak spots. --}}
    <div class="mt-4 grid gap-4 lg:grid-cols-2 xl:grid-cols-12">
        <section class="{{ $tile }} xl:col-span-4">
            <h2 class="text-lg font-bold text-ink">{{ __('cse::ui.today.continue') }}</h2>
            @if ($study['last'])
                <a href="{{ $study['last']['url'] }}" class="mt-3 flex items-center gap-3 rounded-xl border border-line p-3 hover:border-line-strong hover:bg-surface-muted">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-accent-soft text-accent-ink">
                        <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-xs font-semibold text-ink-subtle">{{ __('cse::ui.today.kinds.'.($study['last']['kind'] ?? 'topic')) }} · {{ \Illuminate\Support\Carbon::parse($study['last']['at'])->diffForHumans() }}</span>
                        <span class="block truncate font-semibold text-ink">{{ $study['last']['title'] }}</span>
                    </span>
                </a>
            @else
                <p class="mt-3 text-sm text-ink-muted">{{ __('cse::ui.today.nothing_yet') }}</p>
            @endif

            <h3 class="mt-5 text-sm font-semibold text-ink-muted">{{ __('cse::ui.today.quick') }}</h3>
            <div class="mt-2 grid grid-cols-2 gap-2">
                @foreach ([
                    ['cse.review', 'start_review_short', 'M4 4v6h6M20 20v-6h-6M5 15a8 8 0 0014 3M19 9A8 8 0 005 6'],
                    ['cse.exam', 'mock_exam', 'M12 8v4l3 2M12 3a9 9 0 100 18 9 9 0 000-18z'],
                    ['cse.archive', 'past_questions', 'M4 7h16v13H4zM3 4h18v3H3zM10 12h4'],
                    ['cse.learn', 'lessons', 'M3 6l9-3 9 3-9 3zM7 9v6c2 2 8 2 10 0V9'],
                ] as [$route, $label, $icon])
                    <a href="{{ route($route) }}" class="flex min-h-11 items-center gap-2 rounded-xl border border-line px-3 text-sm font-semibold text-ink-muted hover:border-line-strong hover:bg-surface-muted hover:text-ink">
                        <svg class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                        <span class="truncate">{{ __("cse::ui.today.$label") }}</span>
                    </a>
                @endforeach
            </div>
        </section>

        <section class="{{ $tile }} xl:col-span-5">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-lg font-bold text-ink">{{ __('cse::ui.dashboard.timeline') }}</h2>
                <a href="{{ route('cse.jobs') }}" class="text-sm font-semibold text-ink-muted hover:text-ink hover:underline">{{ __('cse::ui.today.all') }} →</a>
            </div>
            <div class="mt-3">
                @forelse ($timeline as $event)
                    <div class="flex items-center gap-3 border-t border-line py-2.5 first:border-0 first:pt-0">
                        <div class="w-11 shrink-0 text-center leading-tight">
                            <div class="text-[11px] font-semibold uppercase text-ink-subtle">{{ $months[$event['date']->month - 1] }}</div>
                            <div class="text-lg font-bold tabular-nums text-ink">{{ $event['date']->day }}</div>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold {{ $event['kind'] === 'masters' ? 'text-brand dark:text-teal-300' : 'text-accent-ink' }}">{{ match ($event['kind']) { 'job' => __('cse::ui.dashboard.job_deadline'), 'event' => __('cse::ui.panel.events.kinds.'.$event['type']), default => __('cse::ui.dashboard.msc_window') } }}@if ($event['confidence']) · {{ __('cse::ui.dashboard.expected') }}@endif</p>
                            @if ($event['url'])
                                <a href="{{ $event['url'] }}" target="_blank" rel="noopener" class="block truncate text-sm font-semibold text-ink hover:underline">{{ $event['label'] }}</a>
                            @else
                                <p class="truncate text-sm font-semibold text-ink">{{ $event['label'] }}</p>
                            @endif
                        </div>
                        <x-cse::countdown :days="$event['days']" class="shrink-0" />
                    </div>
                @empty
                    <p class="text-sm text-ink-muted">{{ __('cse::ui.dashboard.timeline_empty') }}</p>
                @endforelse
            </div>
        </section>

        <section class="{{ $tile }} lg:col-span-2 xl:col-span-3">
            <h2 class="text-lg font-bold text-ink">{{ __('cse::ui.today.weak') }}</h2>
            @forelse ($study['weak'] as $weak)
                <a href="{{ $weak['topic'] ? route('cse.bank.practice', $weak['topic']) : route('cse.bank') }}" class="mt-3 block rounded-lg first-of-type:mt-3 hover:bg-surface-muted">
                    <div class="flex items-center justify-between gap-2 text-sm">
                        <span class="truncate font-semibold text-ink">{{ $weak['topic']?->displayName() ?? $weak['slug'] }}</span>
                        <span class="shrink-0 tabular-nums font-semibold {{ $weak['accuracy'] < 50 ? 'text-rose-600 dark:text-rose-400' : ($weak['accuracy'] < 75 ? 'text-accent-ink' : 'text-emerald-600 dark:text-emerald-400') }}">{{ $weak['accuracy'] }}%</span>
                    </div>
                    <div class="mt-1 h-2 rounded-full bg-surface-muted"><div class="h-2 rounded-full {{ $weak['accuracy'] < 50 ? 'bg-rose-500' : ($weak['accuracy'] < 75 ? 'bg-accent' : 'bg-emerald-500') }}" style="width: {{ max(3, $weak['accuracy']) }}%"></div></div>
                    <p class="mt-0.5 text-[11px] text-ink-subtle">{{ __('cse::ui.today.weak_count', ['correct' => $weak['correct'], 'total' => $weak['total']]) }}</p>
                </a>
            @empty
                <p class="mt-3 text-sm text-ink-muted">{{ __('cse::ui.today.weak_empty') }}</p>
            @endforelse
        </section>
    </div>

    {{-- Row 3: a year of study. --}}
    <section class="{{ $tile }} mt-4">
        <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
            <h2 class="text-lg font-bold text-ink">{{ __('cse::ui.today.activity') }}</h2>
            <p class="text-sm text-ink-muted">{{ __('cse::ui.today.activity_sub', ['answered' => number_format($study['answered']), 'days' => $study['active_days']]) }}</p>
        </div>
        <div class="mt-4 overflow-x-auto pb-1">
            <div class="grid min-w-[44rem] gap-[3px]" style="grid-template-columns: repeat({{ count($study['heatmap']) }}, minmax(0, 1fr))" role="img" aria-label="{{ __('cse::ui.today.activity') }}">
                @foreach ($study['heatmap'] as $week)
                    <div class="grid gap-[3px]">
                        @foreach ($week as $day)
                            <span @class(['aspect-square rounded-[3px]', 'opacity-0' => $day['future'], $heatLevel($day['count']) => ! $day['future']])
                                  title="{{ \Illuminate\Support\Carbon::parse($day['date'])->translatedFormat('j M Y') }}: {{ $day['count'] }}"></span>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
        <div class="mt-2 flex items-center justify-end gap-1.5 text-[11px] text-ink-subtle">
            {{ __('cse::ui.today.less') }}
            @foreach (['bg-surface-muted', 'bg-teal-200 dark:bg-teal-800', 'bg-teal-400 dark:bg-teal-600', 'bg-teal-600 dark:bg-teal-400', 'bg-teal-800 dark:bg-teal-200'] as $level)
                <span class="size-3 rounded-[3px] {{ $level }}"></span>
            @endforeach
            {{ __('cse::ui.today.more') }}
        </div>
    </section>

    {{-- Row 4: the lecturer market in one line. --}}
    <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['cse.jobs', 'open_jobs', $stats['open_jobs']],
            ['cse.universities', 'universities', $stats['universities']],
            ['cse.universities', 'portals', $stats['portals']],
            ['cse.archive', 'past_questions', $stats['past_questions']],
        ] as [$route, $key, $value])
            <a href="{{ route($route) }}" class="flex items-center justify-between gap-3 rounded-card border border-line bg-surface px-5 py-4 shadow-card hover:border-line-strong">
                <span class="text-sm font-semibold text-ink-muted">{{ __("cse::ui.today.market.$key") }}</span>
                <span class="text-2xl font-bold tabular-nums text-ink">{{ number_format($value) }}</span>
            </a>
        @endforeach
    </div>
</x-cse::layout>
