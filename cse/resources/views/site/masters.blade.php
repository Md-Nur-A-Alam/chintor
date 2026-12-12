@php
    $details = $selected->details ?? [];
    $date = fn ($value): string => $value ? \Illuminate\Support\Carbon::parse($value)->translatedFormat('j M Y') : '—';
    $taka = fn (int $amount): string => '৳'.number_format($amount);
    $maxCost = max(1, $programmes->max(fn ($programme): int => (int) ($programme->details['costEstimate']['max'] ?? 0)));
@endphp
<x-cse::layout :title="__('cse::ui.masters.title')">
    <h1 class="text-2xl font-bold text-ink sm:text-3xl">{{ __('cse::ui.masters.title') }}</h1>
    <p class="mt-2 max-w-3xl text-ink-muted">{{ __('cse::ui.masters.subtitle', ['date' => $date($meta['mastersVerifiedOn'] ?? null)]) }}</p>

    <nav class="mt-6 flex flex-wrap gap-2" aria-label="{{ __('cse::ui.masters.title') }}">
        @foreach ($programmes as $programme)
            @php($current = $programme->is($selected))
            <a href="{{ route('cse.masters', ['u' => $programme->slug]) }}" @if ($current) aria-current="page" @endif
               class="inline-flex min-h-11 items-center gap-2 rounded-xl border px-4 font-semibold {{ $current ? 'border-brand bg-brand text-brand-ink' : 'border-line bg-surface text-ink-muted hover:bg-surface-muted' }}">
                {{ $programme->acronym }}
                <span class="text-xs font-normal opacity-80">{{ str_repeat('●', (int) $programme->difficulty) }}</span>
            </a>
        @endforeach
    </nav>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-cse::card>
                <h2 class="text-xl font-bold text-ink">{{ $selected->name }}</h2>
                <p class="text-sm text-ink-subtle">{{ $selected->city }} · {{ __('cse::ui.masters.difficulty') }} {{ $selected->difficulty }}/5</p>

                <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                    <div><dt class="font-semibold text-ink">{{ __('cse::ui.masters.program') }}</dt><dd class="text-ink-muted">{{ $selected->program }}</dd></div>
                    @if ($divisions = $selected->detailList('cseDivisions'))
                        <div><dt class="font-semibold text-ink">{{ __('cse::ui.masters.divisions') }}</dt><dd class="text-ink-muted">{{ implode(', ', $divisions) }}</dd></div>
                    @endif
                    @if ($intakes = $selected->detailList('intakes'))
                        <div><dt class="font-semibold text-ink">{{ __('cse::ui.masters.intakes') }}</dt><dd class="text-ink-muted">{{ implode(', ', $intakes) }}</dd></div>
                    @endif
                    <div>
                        <dt class="font-semibold text-ink">{{ __('cse::ui.masters.fee') }}</dt>
                        <dd class="text-ink-muted">{{ $selected->application_fee ? $taka($selected->application_fee) : __('cse::ui.masters.see_notice') }}</dd>
                    </div>
                    @if (! empty($details['costEstimate']['min']))
                        <div><dt class="font-semibold text-ink">{{ __('cse::ui.masters.cost') }}</dt><dd class="text-ink-muted">{{ $taka($details['costEstimate']['min']) }}–{{ $taka($details['costEstimate']['max']) }}</dd></div>
                    @endif
                    @foreach (['duration', 'seats', 'funding'] as $key)
                        @if (! empty($details[$key]) && is_string($details[$key]))
                            <div><dt class="font-semibold text-ink">{{ __("cse::ui.masters.$key") }}</dt><dd class="text-ink-muted">{{ $details[$key] }}</dd></div>
                        @endif
                    @endforeach
                </dl>

                @if (! empty($details['pattern']))
                    <p class="mt-4 rounded-xl bg-surface-muted p-3 text-sm text-ink-muted"><span class="font-semibold text-ink">{{ __('cse::ui.masters.pattern') }}:</span> {{ $details['pattern'] }}</p>
                @endif

                <div class="mt-4 flex flex-wrap gap-2">
                    @if ($selected->portal)
                        <a href="{{ $selected->portal }}" target="_blank" rel="noopener" class="inline-flex min-h-10 items-center rounded-xl bg-accent px-4 text-sm font-semibold text-on-accent hover:bg-accent-hover">{{ __('cse::ui.masters.portal') }}</a>
                    @endif
                    @if ($selected->dept_page)
                        <a href="{{ $selected->dept_page }}" target="_blank" rel="noopener" class="inline-flex min-h-10 items-center rounded-xl border border-line px-4 text-sm font-semibold text-ink-muted hover:bg-surface-muted">{{ __('cse::ui.masters.department') }}</a>
                    @endif
                </div>
            </x-cse::card>

            <x-cse::card :title="__('cse::ui.masters.next')">
                <ul class="space-y-3">
                    @foreach ($selected->expectedWindows() as $window)
                        <li class="rounded-xl border border-line p-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="font-semibold text-ink">{{ $window['semester'] }}: {{ $date($window['start']) }} – {{ $date($window['end']) }}</p>
                                @if ($window['start'] && $window['start']->gte($today))
                                    <x-cse::countdown :days="(int) $today->diffInDays($window['start'])" />
                                @else
                                    <span class="text-xs font-semibold text-ink-subtle">{{ __('cse::ui.masters.open_or_passed') }}</span>
                                @endif
                            </div>
                            <p class="mt-1 text-xs text-ink-subtle">{{ __('cse::ui.dashboard.expected') }} · {{ __('cse::ui.dashboard.confidence', ['level' => __('cse::ui.masters.confidence.'.$window['confidence'])]) }}</p>
                            @if ($window['basis'])<p class="mt-1 text-sm text-ink-muted">{{ $window['basis'] }}</p>@endif
                        </li>
                    @endforeach
                </ul>
            </x-cse::card>

            @if (! empty($details['pastCycles']))
                <x-cse::card :title="__('cse::ui.masters.past')">
                    <ul class="divide-y divide-line text-sm">
                        @foreach ($details['pastCycles'] as $cycle)
                            <li class="py-2.5">
                                <p class="font-semibold text-ink">{{ $cycle['semester'] ?? '' }}: {{ $date($cycle['applyFrom'] ?? null) }} – {{ $date($cycle['applyTo'] ?? null) }}</p>
                                <p class="text-ink-muted">
                                    @if (! empty($cycle['notice'])){{ __('cse::ui.masters.notice', ['date' => $date($cycle['notice'])]) }} · @endif
                                    @if (! empty($cycle['exam'])){{ __('cse::ui.masters.exam', ['date' => $date($cycle['exam'])]) }} · @endif
                                    @if (! empty($cycle['selectionList'])){{ __('cse::ui.masters.list', ['date' => $cycle['selectionList']]) }} · @endif
                                    <span class="text-ink-subtle">{{ $cycle['source'] ?? '' }}</span>
                                </p>
                            </li>
                        @endforeach
                    </ul>
                </x-cse::card>
            @endif

            <div class="grid gap-6 md:grid-cols-2">
                @if ($eligibility = $selected->detailList('eligibility'))
                    <x-cse::card :title="__('cse::ui.masters.eligibility')">
                        <ul class="list-disc space-y-1 ps-5 text-sm text-ink-muted">@foreach ($eligibility as $item)<li>{{ $item }}</li>@endforeach</ul>
                    </x-cse::card>
                @endif
                @if (! empty($details['selection']) && is_string($details['selection']))
                    <x-cse::card :title="__('cse::ui.masters.selection')">
                        <p class="text-sm text-ink-muted">{{ $details['selection'] }}</p>
                    </x-cse::card>
                @endif
            </div>

            @if ($tips = $selected->detailList('tips'))
                <x-cse::card :title="__('cse::ui.masters.tips')">
                    <ul class="list-disc space-y-1 ps-5 text-sm text-ink-muted">@foreach ($tips as $tip)<li>{{ $tip }}</li>@endforeach</ul>
                </x-cse::card>
            @endif
        </div>

        <div class="space-y-6">
            <x-cse::card :title="__('cse::ui.masters.cost_chart')">
                <ul class="space-y-3">
                    @foreach ($programmes as $programme)
                        @php($cost = $programme->details['costEstimate'] ?? [])
                        @if (! empty($cost['max']))
                            <li>
                                <div class="flex justify-between text-sm"><span class="font-semibold text-ink">{{ $programme->acronym }}</span><span class="text-ink-muted">{{ $taka($cost['min'] ?? 0) }}–{{ $taka($cost['max']) }}</span></div>
                                <div class="relative mt-1 h-2.5 rounded-full bg-surface-muted">
                                    <div class="absolute h-2.5 rounded-full bg-teal-500 dark:bg-teal-400" style="left: {{ round(($cost['min'] ?? 0) / $maxCost * 100) }}%; right: {{ 100 - round($cost['max'] / $maxCost * 100) }}%"></div>
                                </div>
                            </li>
                        @endif
                    @endforeach
                </ul>
                <p class="mt-4 text-xs text-ink-subtle">{{ __('cse::ui.masters.cost_note') }}</p>
            </x-cse::card>

            @if ($documents)
                <x-cse::card :title="__('cse::ui.masters.documents')">
                    <ul class="space-y-2 text-sm text-ink-muted">
                        @foreach ($documents as $document)
                            <li class="flex gap-2"><span class="text-brand dark:text-teal-300" aria-hidden="true">✓</span>{{ $document }}</li>
                        @endforeach
                    </ul>
                </x-cse::card>
            @endif
        </div>
    </div>
</x-cse::layout>
