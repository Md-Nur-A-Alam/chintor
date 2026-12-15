{{-- The study roadmap: subjects in order on a timeline, with today's place and practice results per subject. --}}
@php
    $date = fn (string $value): string => \Illuminate\Support\Carbon::parse($value)->translatedFormat('j M');
    $percent = (int) round($elapsed / $total * 100);
@endphp
<x-cse::layout :title="__('cse::ui.guide.planner.title')">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-ink sm:text-3xl">{{ $planner['title'] ?? __('cse::ui.guide.planner.title') }}</h1>
            <p class="mt-2 max-w-3xl text-ink-muted">{{ __('cse::ui.guide.planner.subtitle', ['from' => \Illuminate\Support\Carbon::parse($planner['start'])->translatedFormat('j M Y'), 'to' => \Illuminate\Support\Carbon::parse($planner['end'])->translatedFormat('j M Y')]) }}</p>
        </div>
        <div class="w-full max-w-sm rounded-card border border-line bg-surface p-4 shadow-card">
            <div class="flex items-baseline justify-between text-sm">
                <span class="font-semibold text-ink">{{ __('cse::ui.guide.planner.progress') }}</span>
                <span class="tabular-nums text-ink-muted">{{ __('cse::ui.guide.planner.day_of', ['day' => $elapsed, 'total' => $total]) }}</span>
            </div>
            <div class="mt-2 h-2 overflow-hidden rounded-full bg-surface-muted" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ __('cse::ui.guide.planner.progress') }}">
                <div class="h-full rounded-full bg-accent" style="width: {{ $percent }}%"></div>
            </div>
        </div>
    </div>
    @if (! empty($planner['note']))<p class="mt-2 max-w-3xl text-sm text-ink-subtle">{{ $planner['note'] }}</p>@endif

    <ol class="relative mt-8 grid gap-4 before:absolute before:inset-y-2 before:start-[1.1875rem] before:w-0.5 before:bg-line md:grid-cols-2 md:before:hidden 2xl:grid-cols-3">
        @foreach ($subjects as $subject)
            @php
                $tone = ['past' => 'bg-surface-muted text-ink-muted ring-line', 'now' => 'bg-accent text-on-accent ring-accent', 'next' => 'bg-surface text-ink ring-line'][$subject['state']];
                $accuracyTone = $subject['accuracy'] === null ? 'text-ink-subtle' : ($subject['accuracy'] >= 70 ? 'text-emerald-600 dark:text-emerald-400' : ($subject['accuracy'] >= 50 ? 'text-amber-600 dark:text-amber-400' : 'text-rose-600 dark:text-rose-400'));
            @endphp
            <li class="relative flex gap-4 md:block">
                <span class="relative z-10 grid size-10 shrink-0 place-items-center rounded-full text-sm font-bold tabular-nums ring-2 md:hidden {{ $tone }}">{{ $loop->iteration }}</span>
                <article @class(['flex min-w-0 flex-1 flex-col rounded-card border bg-surface p-5 shadow-card md:h-full', 'border-accent ring-2 ring-accent/30' => $subject['state'] === 'now', 'border-line' => $subject['state'] !== 'now', 'opacity-80' => $subject['state'] === 'past'])>
                    <div class="flex items-center gap-2">
                        <span class="hidden size-8 shrink-0 place-items-center rounded-full text-xs font-bold tabular-nums ring-2 md:grid {{ $tone }}">{{ $loop->iteration }}</span>
                        <span class="text-xs font-semibold text-ink-subtle">{{ $date($subject['start']) }} – {{ $date($subject['end']) }} · {{ __('cse::ui.guide.planner.days', ['count' => $subject['days']]) }}</span>
                        <span class="ms-auto rounded-full px-2 py-0.5 text-xs font-semibold {{ $subject['state'] === 'now' ? 'bg-accent-soft text-accent-ink' : 'bg-surface-muted text-ink-muted' }}">{{ __('cse::ui.guide.planner.states.'.$subject['state']) }}</span>
                    </div>
                    <h2 class="mt-2 text-lg font-bold text-ink"><a href="{{ route('cse.planner.show', $subject['id']) }}" class="hover:underline">{{ $subject['title'] }}</a></h2>

                    <ul class="mt-2 space-y-0.5 text-sm text-ink-muted">
                        @foreach ($subject['dayList'] ?? [] as $day)
                            <li @class(['flex gap-2', 'font-semibold text-ink' => $day['date'] === $today])>
                                <span class="w-12 shrink-0 tabular-nums text-ink-subtle">{{ $date($day['date']) }}</span>
                                <span>{{ $day['label'] }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-auto flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-line pt-3 text-sm">
                        <span class="text-ink-muted">{{ __('cse::ui.guide.planner.answered', ['count' => number_format($subject['answered'])]) }}</span>
                        <span class="font-semibold tabular-nums {{ $accuracyTone }}">{{ $subject['accuracy'] === null ? __('cse::ui.guide.planner.not_started') : __('cse::ui.guide.planner.accuracy', ['percent' => $subject['accuracy']]) }}</span>
                        <span class="ms-auto flex flex-wrap gap-2">
                            @foreach ($subject['bank'] as $topic)
                                <a href="{{ route('cse.bank.practice', $topic) }}" class="inline-flex min-h-9 items-center rounded-lg bg-brand-soft px-2.5 text-xs font-semibold text-brand hover:opacity-90 dark:text-teal-200">{{ $topic->displayName() }} →</a>
                            @endforeach
                        </span>
                    </div>
                </article>
            </li>
        @endforeach
    </ol>
</x-cse::layout>
