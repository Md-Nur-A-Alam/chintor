@php
    $date = fn ($value): string => $value ? \Illuminate\Support\Carbon::parse($value)->translatedFormat('j M Y') : '—';
@endphp
<x-cse::layout :title="__('cse::ui.jobs.title')">
    <h1 class="text-2xl font-bold text-ink sm:text-3xl">{{ __('cse::ui.jobs.title') }}</h1>
    @if (! empty($meta['note']))
        <p class="mt-2 max-w-3xl text-ink-muted">{{ $meta['note'] }}</p>
    @endif

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-cse::card :title="__('cse::ui.jobs.open')">
                <div class="space-y-4">
                    @forelse ($jobs as $job)
                        <article id="job-{{ $job->id }}" class="scroll-mt-24 rounded-xl border border-line p-4 target:ring-2 target:ring-accent {{ $job->isOpen($today) ? '' : 'opacity-70' }}">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-ink-muted">{{ $job->university }}</p>
                                    <h3 class="font-bold text-ink">{{ $job->title }}</h3>
                                </div>
                                <x-cse::countdown :days="$job->daysLeft($today)" />
                            </div>
                            <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-ink-muted">
                                <span class="rounded-full bg-brand-soft px-2 py-0.5 text-xs font-semibold text-brand dark:text-teal-200">{{ __('cse::ui.jobs.relevance.'.$job->relevance) }}</span>
                                @if ($job->employment)<span>{{ $job->employment }}</span>@endif
                                <span>{{ __('cse::ui.jobs.deadline', ['date' => $job->deadline ? $date($job->deadline) : __('cse::ui.jobs.see_post')]) }}</span>
                                @if ($job->posted_on)<span>{{ __('cse::ui.jobs.posted', ['date' => $date($job->posted_on)]) }}</span>@endif
                            </div>
                            @if ($job->deadline_note)<p class="mt-2 text-sm text-ink-subtle">{{ $job->deadline_note }}</p>@endif
                            @if ($job->requirements)
                                <ul class="mt-2 list-disc space-y-0.5 ps-5 text-sm text-ink-muted">@foreach ($job->requirements as $requirement)<li>{{ $requirement }}</li>@endforeach</ul>
                            @endif
                            @if ($job->salary)<p class="mt-2 text-sm text-ink-muted">{{ __('cse::ui.jobs.salary', ['salary' => $job->salary]) }}</p>@endif
                            @if ($job->url)
                                <a href="{{ $job->url }}" target="_blank" rel="noopener" class="mt-3 inline-flex min-h-10 items-center rounded-xl bg-accent px-4 text-sm font-semibold text-on-accent hover:bg-accent-hover">{{ __('cse::ui.jobs.open_circular') }}</a>
                            @endif
                        </article>
                    @empty
                        <p class="text-ink-muted">{{ __('cse::ui.jobs.empty') }}</p>
                    @endforelse
                </div>
            </x-cse::card>

            <x-cse::card :title="__('cse::ui.jobs.history')">
                <p class="-mt-2 mb-3 text-sm text-ink-subtle">{{ __('cse::ui.jobs.history_note') }}</p>
                <ul class="divide-y divide-line">
                    @foreach ($history as $post)
                        <li class="py-3">
                            @if ($post->url)
                                <a href="{{ $post->url }}" target="_blank" rel="noopener" class="font-semibold text-ink hover:underline">{{ $post->university }}: {{ $post->title }}</a>
                            @else
                                <p class="font-semibold text-ink">{{ $post->university }}: {{ $post->title }}</p>
                            @endif
                            <p class="text-sm text-ink-subtle">{{ __('cse::ui.jobs.history_dates', ['posted' => $date($post->posted), 'deadline' => $date($post->deadline)]) }}</p>
                        </li>
                    @endforeach
                </ul>
            </x-cse::card>
        </div>

        <div class="space-y-6">
            <x-cse::card :title="__('cse::ui.jobs.watchlist')" x-data="{ universities: @js($watchable) }">
                <template x-if="$store.watchlist.ids.length === 0">
                    <p class="text-sm text-ink-muted">{{ __('cse::ui.jobs.watchlist_empty') }}</p>
                </template>
                <ul class="space-y-2">
                    <template x-for="university in universities.filter((item) => $store.watchlist.has(item.slug))" x-bind:key="university.slug">
                        <li class="flex flex-wrap items-center gap-x-3 text-sm">
                            <span class="font-semibold text-ink" x-text="university.acronym"></span>
                            <a x-show="university.career_portal" x-bind:href="university.career_portal" target="_blank" rel="noopener" class="text-accent hover:underline">{{ __('cse::ui.jobs.career_page') }}</a>
                            <a x-show="university.website" x-bind:href="university.website" target="_blank" rel="noopener" class="text-ink-muted hover:underline">{{ __('cse::ui.jobs.website') }}</a>
                        </li>
                    </template>
                </ul>
            </x-cse::card>

            <x-cse::card :title="__('cse::ui.jobs.routine')">
                <dl class="space-y-3 text-sm">
                    @foreach (['weekly', 'monthly', 'peak'] as $routine)
                        <div>
                            <dt class="font-semibold text-ink">{{ __("cse::ui.jobs.routine_$routine") }}</dt>
                            <dd class="text-ink-muted">{{ __("cse::ui.jobs.routine_{$routine}_body") }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-cse::card>

            <x-cse::card :title="__('cse::ui.jobs.aggregators')">
                <ul class="space-y-3 text-sm">
                    @foreach ($aggregators as $aggregator)
                        <li>
                            <a href="{{ $aggregator->url }}" target="_blank" rel="noopener" class="font-semibold text-accent hover:underline">{{ $aggregator->name }}</a>
                            @if ($aggregator->tip)<p class="text-ink-muted">{{ $aggregator->tip }}</p>@endif
                        </li>
                    @endforeach
                </ul>
            </x-cse::card>

            <x-cse::card :title="__('cse::ui.universities.portal')">
                <ul class="grid grid-cols-2 gap-2 text-sm">
                    @foreach ($portals as $university)
                        <li><a href="{{ $university->career_portal }}" target="_blank" rel="noopener" class="flex min-h-10 items-center rounded-lg px-2 text-ink-muted hover:bg-surface-muted hover:text-ink">{{ $university->acronym }} <span class="ms-auto text-xs text-ink-subtle">T{{ $university->tier }}</span></a></li>
                    @endforeach
                </ul>
            </x-cse::card>
        </div>
    </div>
</x-cse::layout>
