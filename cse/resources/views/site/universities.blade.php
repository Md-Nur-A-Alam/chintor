@php
    $taka = fn (int $amount): string => '৳'.number_format($amount);
    $field = 'h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm text-ink focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus/30';
@endphp
<x-cse::layout :title="__('cse::ui.universities.title')">
    <h1 class="text-2xl font-bold text-ink sm:text-3xl">{{ __('cse::ui.universities.title') }}</h1>
    <p class="mt-2 max-w-3xl text-ink-muted">{{ __('cse::ui.universities.subtitle') }}</p>

    @include('cse::site._market')

    <form method="GET" action="{{ route('cse.universities') }}" class="mt-6 rounded-card border border-line bg-surface p-4 shadow-card">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <label class="lg:col-span-2">
                <span class="mb-1 block text-xs font-semibold text-ink-muted">{{ __('cse::ui.universities.search') }}</span>
                <input type="search" name="q" value="{{ $filters['q'] }}" class="{{ $field }}">
            </label>
            <label>
                <span class="mb-1 block text-xs font-semibold text-ink-muted">{{ __('cse::ui.universities.tier') }}</span>
                <select name="tier" class="{{ $field }}">
                    <option value="">{{ __('cse::ui.universities.all') }}</option>
                    @foreach ([1, 2, 3] as $tier)
                        <option value="{{ $tier }}" @selected($filters['tier'] === $tier)>{{ __('cse::ui.common.tier', ['tier' => $tier]) }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="mb-1 block text-xs font-semibold text-ink-muted">{{ __('cse::ui.universities.division') }}</span>
                <select name="division" class="{{ $field }}">
                    <option value="">{{ __('cse::ui.universities.all') }}</option>
                    @foreach ($divisions as $division)
                        <option value="{{ $division }}" @selected($filters['division'] === $division)>{{ $division }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="mb-1 block text-xs font-semibold text-ink-muted">{{ __('cse::ui.universities.min_salary') }}</span>
                <select name="min_salary" class="{{ $field }}">
                    <option value="">{{ __('cse::ui.universities.all') }}</option>
                    @foreach ($minSalaries as $amount)
                        <option value="{{ $amount }}" @selected($filters['min_salary'] === $amount)>{{ $taka($amount) }}+</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-3">
            <label class="flex items-center gap-2 text-sm text-ink-muted">
                {{ __('cse::ui.universities.sort') }}
                <select name="sort" class="h-10 rounded-xl border border-line bg-surface px-2 text-sm text-ink">
                    @foreach ($sorts as $sort)
                        <option value="{{ $sort }}" @selected($filters['sort'] === $sort)>{{ __("cse::ui.universities.sorts.$sort") }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex min-h-10 items-center gap-2 text-sm text-ink-muted"><input type="checkbox" name="portal" value="1" @checked($filters['portal']) class="size-4 accent-teal-600"> {{ __('cse::ui.universities.only_portal') }}</label>
            <label class="flex min-h-10 items-center gap-2 text-sm text-ink-muted"><input type="checkbox" name="all" value="1" @checked($filters['all']) class="size-4 accent-teal-600"> {{ __('cse::ui.universities.include_all') }}</label>
            <div class="ms-auto flex gap-2">
                <a href="{{ route('cse.universities') }}" class="inline-flex h-10 items-center rounded-xl px-4 text-sm font-semibold text-ink-muted hover:bg-surface-muted">{{ __('cse::ui.universities.reset') }}</a>
                <button type="submit" class="inline-flex h-10 items-center rounded-xl bg-brand px-5 text-sm font-semibold text-brand-ink hover:opacity-90">{{ __('cse::ui.universities.apply') }}</button>
            </div>
        </div>
    </form>

    <p class="mt-5 text-sm font-semibold text-ink-muted" aria-live="polite">{{ __('cse::ui.universities.results', ['count' => $universities->count()]) }}</p>

    <div class="mt-3 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($universities as $university)
            @php($salary = $university->typicalSalary())
            <article class="flex flex-col rounded-card border border-line bg-surface p-5 shadow-card" x-data>
                <div class="flex items-start gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full bg-brand-soft px-2 py-0.5 text-xs font-semibold text-brand dark:text-teal-200">{{ __('cse::ui.common.tier', ['tier' => $university->tier]) }}</span>
                            @unless ($university->has_cse)
                                <span class="rounded-full bg-surface-muted px-2 py-0.5 text-xs font-semibold text-ink-subtle">{{ __('cse::ui.universities.no_cse') }}</span>
                            @endunless
                        </div>
                        <h2 class="mt-2 font-bold leading-snug text-ink">{{ $university->acronym }}</h2>
                        <p class="text-sm text-ink-muted">{{ $university->name }}</p>
                        <p class="text-xs text-ink-subtle">{{ $university->city }}@if ($university->established) · {{ __('cse::ui.universities.established', ['year' => $university->established]) }}@endif</p>
                    </div>
                    <button type="button" class="grid size-11 shrink-0 place-items-center rounded-xl hover:bg-surface-muted"
                            x-on:click="$store.watchlist.toggle(@js($university->slug))"
                            x-bind:aria-pressed="$store.watchlist.has(@js($university->slug))">
                        <span class="sr-only">{{ __('cse::ui.universities.watchlist') }}: {{ $university->acronym }}</span>
                        <svg class="size-6" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"
                             x-bind:class="$store.watchlist.has(@js($university->slug)) ? 'fill-sun-400 text-sun-500' : 'fill-none text-ink-subtle'">
                            <path stroke-linejoin="round" d="M12 3l2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3l-5.6 2.9 1.1-6.2L3 9.6l6.2-.9z"/>
                        </svg>
                    </button>
                </div>

                <p class="mt-3 text-lg font-bold text-ink">
                    @if ($salary)
                        {{ $taka($salary) }}<span class="text-sm font-normal text-ink-subtle">{{ __('cse::ui.common.per_month') }}</span>
                        <span class="ms-1 rounded-full px-2 py-0.5 text-xs font-semibold {{ $university->salary_reported ? 'bg-brand-soft text-brand dark:text-teal-200' : 'bg-surface-muted text-ink-subtle' }}">{{ $university->salary_reported ? __('cse::ui.common.reported') : __('cse::ui.common.estimated') }}</span>
                    @else
                        <span class="text-sm font-normal text-ink-subtle">—</span>
                    @endif
                </p>

                <div class="mt-3 flex flex-wrap gap-2">
                    @if ($university->career_portal)
                        <a href="{{ $university->career_portal }}" target="_blank" rel="noopener" class="inline-flex min-h-10 items-center rounded-xl bg-accent px-3 text-sm font-semibold text-on-accent hover:bg-accent-hover">{{ __('cse::ui.universities.portal') }}</a>
                    @else
                        <span class="inline-flex min-h-10 items-center text-sm text-ink-subtle">{{ __('cse::ui.universities.no_portal') }}</span>
                    @endif
                    @if ($university->website)
                        <a href="{{ $university->website }}" target="_blank" rel="noopener" class="inline-flex min-h-10 items-center rounded-xl border border-line px-3 text-sm font-semibold text-ink-muted hover:bg-surface-muted">{{ __('cse::ui.universities.website') }}</a>
                    @endif
                </div>

                <details class="group mt-3 border-t border-line pt-3 text-sm">
                    <summary class="flex min-h-10 cursor-pointer items-center font-semibold text-ink-muted hover:text-ink">{{ __('cse::ui.universities.details') }}</summary>
                    <div class="mt-2 space-y-3 text-ink-muted">
                        @if ($university->circular_channels)
                            <div>
                                <p class="font-semibold text-ink">{{ __('cse::ui.universities.channels') }}</p>
                                <ul class="mt-1 list-disc space-y-0.5 ps-5">@foreach ($university->circular_channels as $channel)<li>{{ $channel }}</li>@endforeach</ul>
                            </div>
                        @endif
                        @if ($university->likely_windows)
                            <div>
                                <p class="font-semibold text-ink">{{ __('cse::ui.universities.windows') }}</p>
                                <ul class="mt-1 list-disc space-y-0.5 ps-5">@foreach ($university->likely_windows as $window)<li>{{ $window }}</li>@endforeach</ul>
                            </div>
                        @endif
                        @if ($university->salary_note || $university->salary_source)
                            <div>
                                <p class="font-semibold text-ink">{{ __('cse::ui.universities.salary_note') }}</p>
                                @if ($university->salary_min && $university->salary_max)<p>{{ $taka($university->salary_min) }}–{{ $taka($university->salary_max) }}</p>@endif
                                @if ($university->salary_note)<p>{{ $university->salary_note }}</p>@endif
                                @if ($university->salary_source)<p class="text-xs text-ink-subtle">{{ __('cse::ui.universities.source', ['source' => $university->salary_source]) }}@if ($university->salary_reported_updated) · {{ __('cse::ui.universities.updated', ['date' => $university->salary_reported_updated]) }}@endif</p>@endif
                            </div>
                        @endif
                        @if ($university->notes)<p>{{ $university->notes }}</p>@endif
                        @if ($university->location_approx)<p class="text-xs text-ink-subtle">{{ __('cse::ui.universities.approx') }}</p>@endif
                    </div>
                </details>
            </article>
        @empty
            <p class="text-ink-muted md:col-span-2 xl:col-span-3">{{ __('cse::ui.universities.empty') }}</p>
        @endforelse
    </div>
</x-cse::layout>
