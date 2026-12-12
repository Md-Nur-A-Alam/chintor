{{-- The lecturer market at a glance: when universities hire, what they pay, where they are. --}}
@php
    $months = __('cse::ui.months');
    $maxMonth = max(1, max($insights['hiringMonths']));
    $maxSalary = max(1, max($insights['salaryByTier'] ?: [0]));
    $maxDivision = max(1, max($insights['byDivision'] ?: [0]));
@endphp
<div class="mt-6 grid gap-4 lg:grid-cols-2 2xl:grid-cols-3">
    <x-cse::card :title="__('cse::ui.dashboard.calendar')">
        <div class="flex h-36 items-end gap-1 sm:gap-2" role="img" aria-label="{{ __('cse::ui.dashboard.calendar') }}">
            @foreach ($insights['hiringMonths'] as $month => $count)
                <div class="flex flex-1 flex-col items-center gap-1">
                    <span class="text-[11px] text-ink-subtle">{{ $count }}</span>
                    <div class="w-full rounded-t-md bg-teal-500 dark:bg-teal-400" style="height: {{ max(2, round($count / $maxMonth * 96)) }}px"></div>
                    <span class="text-[11px] text-ink-muted">{{ $months[$month - 1] }}</span>
                </div>
            @endforeach
        </div>
        <p class="mt-3 text-xs text-ink-subtle">{{ __('cse::ui.dashboard.calendar_note') }}</p>
    </x-cse::card>

    <x-cse::card :title="__('cse::ui.dashboard.salary_by_tier')">
        <ul class="space-y-3">
            @foreach ($insights['salaryByTier'] as $tier => $salary)
                <li>
                    <div class="flex justify-between text-sm"><span class="text-ink-muted">{{ __('cse::ui.common.tier', ['tier' => $tier]) }}</span><span class="font-semibold text-ink">{{ $salary ? $taka($salary) : '—' }}</span></div>
                    <div class="mt-1 h-2.5 rounded-full bg-surface-muted"><div class="h-2.5 rounded-full bg-accent" style="width: {{ round($salary / $maxSalary * 100) }}%"></div></div>
                </li>
            @endforeach
        </ul>
        <p class="mt-3 text-xs text-ink-subtle">{{ __('cse::ui.dashboard.salary_note') }}</p>
    </x-cse::card>

    <x-cse::card :title="__('cse::ui.dashboard.by_division')" class="lg:col-span-2 2xl:col-span-1">
        <ul class="space-y-2">
            @foreach ($insights['byDivision'] as $division => $count)
                <li class="flex items-center gap-3 text-sm">
                    <a href="{{ route('cse.universities', ['division' => $division]) }}" class="w-28 shrink-0 text-ink-muted hover:text-ink hover:underline">{{ $division }}</a>
                    <div class="h-2.5 flex-1 rounded-full bg-surface-muted"><div class="h-2.5 rounded-full bg-teal-500 dark:bg-teal-400" style="width: {{ round($count / $maxDivision * 100) }}%"></div></div>
                    <span class="w-8 text-end font-semibold text-ink">{{ $count }}</span>
                </li>
            @endforeach
        </ul>
    </x-cse::card>
</div>
