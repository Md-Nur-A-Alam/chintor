@php
    $months = __('cse::ui.months');
    $maxMonth = max(1, max($hiringMonths));
    $maxSalary = max(1, max($salaryByTier ?: [0]));
    $maxDivision = max(1, max($byDivision ?: [0]));
    $taka = fn (int $amount): string => '৳'.number_format($amount);
@endphp
<x-cse::layout :title="__('cse::ui.nav.dashboard')">
    <section class="rounded-card bg-brand p-6 text-brand-ink shadow-card sm:p-8">
        <h1 class="max-w-3xl text-2xl font-bold leading-snug sm:text-3xl">{{ __('cse::ui.dashboard.title') }}</h1>
        <p class="mt-2 max-w-2xl text-brand-ink/80">{{ __('cse::ui.dashboard.subtitle') }}</p>
        <div class="mt-5 flex flex-wrap gap-3">
            <a href="{{ route('cse.jobs') }}" class="inline-flex min-h-11 items-center rounded-xl bg-accent px-5 font-semibold text-on-accent shadow-glow hover:bg-accent-hover">{{ __('cse::ui.dashboard.see_jobs') }}</a>
            <a href="{{ route('cse.universities') }}" class="inline-flex min-h-11 items-center rounded-xl border border-white/30 px-5 font-semibold hover:bg-white/10">{{ __('cse::ui.dashboard.see_universities') }}</a>
        </div>
    </section>

    <dl class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ([
            ['universities', $stats['universities'], __('cse::ui.dashboard.kpi.universities_sub', ['count' => $stats['listed']])],
            ['portals', $stats['portals'], __('cse::ui.dashboard.kpi.portals_sub')],
            ['open_jobs', $stats['open_jobs'], __('cse::ui.dashboard.kpi.open_jobs_sub')],
            ['salary_reports', $stats['salary_reports'], __('cse::ui.dashboard.kpi.salary_reports_sub')],
        ] as [$key, $value, $sub])
            <div class="rounded-card border border-line bg-surface p-4 shadow-card">
                <dt class="text-sm text-ink-muted">{{ __("cse::ui.dashboard.kpi.$key") }}</dt>
                <dd class="mt-1 text-3xl font-bold text-ink">{{ $value }}</dd>
                <dd class="text-xs text-ink-subtle">{{ $sub }}</dd>
            </div>
        @endforeach
    </dl>

    <div class="mt-6 grid gap-6 lg:grid-cols-5">
        <x-cse::card :title="__('cse::ui.dashboard.timeline')" class="lg:col-span-3">
            @forelse ($timeline as $event)
                <div class="flex items-start gap-3 border-t border-line py-3 first:border-0 first:pt-0">
                    <div class="w-14 shrink-0 text-center">
                        <div class="text-xs font-semibold uppercase text-ink-subtle">{{ $months[$event['date']->month - 1] }}</div>
                        <div class="text-xl font-bold text-ink">{{ $event['date']->day }}</div>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-semibold {{ $event['kind'] === 'job' ? 'text-accent' : 'text-brand dark:text-teal-300' }}">
                            {{ $event['kind'] === 'job' ? __('cse::ui.dashboard.job_deadline') : __('cse::ui.dashboard.msc_window') }}
                            @if ($event['confidence'])
                                · {{ __('cse::ui.dashboard.expected') }} ({{ __('cse::ui.dashboard.confidence', ['level' => __('cse::ui.masters.confidence.'.$event['confidence'])]) }})
                            @endif
                        </p>
                        @if ($event['url'])
                            <a href="{{ $event['url'] }}" target="_blank" rel="noopener" class="font-semibold text-ink hover:underline">{{ $event['label'] }}</a>
                        @else
                            <p class="font-semibold text-ink">{{ $event['label'] }}</p>
                        @endif
                    </div>
                    <x-cse::countdown :days="$event['days']" class="shrink-0" />
                </div>
            @empty
                <p class="text-ink-muted">{{ __('cse::ui.dashboard.timeline_empty') }}</p>
            @endforelse
        </x-cse::card>

        <x-cse::card :title="__('cse::ui.dashboard.start')" class="lg:col-span-2">
            <ul class="space-y-3">
                @foreach (['jobs', 'masters', 'universities'] as $page)
                    <li>
                        <a href="{{ route("cse.$page") }}" class="block rounded-xl border border-line p-4 hover:border-line-strong hover:bg-surface-muted">
                            <span class="font-semibold text-ink">{{ __("cse::ui.nav.$page") }} →</span>
                            <span class="mt-1 block text-sm text-ink-muted">{{ __("cse::ui.dashboard.start_$page") }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </x-cse::card>
    </div>

    <x-cse::card :title="__('cse::ui.dashboard.calendar')" class="mt-6">
        <div class="flex h-40 items-end gap-1.5 sm:gap-3" role="img" aria-label="{{ __('cse::ui.dashboard.calendar') }}">
            @foreach ($hiringMonths as $month => $count)
                <div class="flex flex-1 flex-col items-center gap-1">
                    <span class="text-xs text-ink-subtle">{{ $count }}</span>
                    <div class="w-full rounded-t-md bg-teal-500 dark:bg-teal-400" style="height: {{ max(2, round($count / $maxMonth * 100)) }}px"></div>
                    <span class="text-xs text-ink-muted">{{ $months[$month - 1] }}</span>
                </div>
            @endforeach
        </div>
        <p class="mt-4 text-sm text-ink-subtle">{{ __('cse::ui.dashboard.calendar_note') }}</p>
    </x-cse::card>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <x-cse::card :title="__('cse::ui.dashboard.salary_by_tier')">
            <ul class="space-y-3">
                @foreach ($salaryByTier as $tier => $salary)
                    <li>
                        <div class="flex justify-between text-sm"><span class="text-ink-muted">{{ __('cse::ui.common.tier', ['tier' => $tier]) }}</span><span class="font-semibold text-ink">{{ $salary ? $taka($salary) : '—' }}</span></div>
                        <div class="mt-1 h-2.5 rounded-full bg-surface-muted"><div class="h-2.5 rounded-full bg-accent" style="width: {{ round($salary / $maxSalary * 100) }}%"></div></div>
                    </li>
                @endforeach
            </ul>
            <p class="mt-4 text-sm text-ink-subtle">{{ __('cse::ui.dashboard.salary_note') }}</p>
        </x-cse::card>

        <x-cse::card :title="__('cse::ui.dashboard.by_division')">
            <ul class="space-y-2">
                @foreach ($byDivision as $division => $count)
                    <li class="flex items-center gap-3 text-sm">
                        <a href="{{ route('cse.universities', ['division' => $division]) }}" class="w-28 shrink-0 text-ink-muted hover:text-ink hover:underline">{{ $division }}</a>
                        <div class="h-2.5 flex-1 rounded-full bg-surface-muted"><div class="h-2.5 rounded-full bg-teal-500 dark:bg-teal-400" style="width: {{ round($count / $maxDivision * 100) }}%"></div></div>
                        <span class="w-8 text-end font-semibold text-ink">{{ $count }}</span>
                    </li>
                @endforeach
            </ul>
        </x-cse::card>
    </div>
</x-cse::layout>
