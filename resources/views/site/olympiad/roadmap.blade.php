@use('App\Support\Localization')
@use('App\Support\OlympiadGuide')

{{--
    Prep roadmap: the four phases built on the topic tiers, the 26-week
    journey of Chintor's Olympiad course (session titles only; lesson
    plans and answers stay in the course), the three kinds of mock test and
    a suggested weekly rhythm.
--}}
@php
    $tierStyles = ['must' => 'bg-accent text-on-accent', 'should' => 'bg-brand text-brand-ink', 'good' => 'bg-amber-400 text-amber-950'];
    $kindStyles = ['lesson' => 'bg-surface text-ink ring-line', 'clinic' => 'bg-brand-soft text-brand ring-brand/25', 'mock' => 'bg-accent-soft text-accent-ink ring-accent/25'];
    $phaseColors = ['from-coral-600 to-coral-700', 'from-coral-700 to-coral-800', 'from-coral-800 to-coral-900', 'from-teal-600 to-teal-700', 'from-teal-700 to-teal-800', 'from-teal-800 to-teal-950'];
    $sessions = collect($roadmap['sessions'] ?? [])->map(fn (array $list) => collect($list)->groupBy('week'));
    $events = $roadmap['events'] ?? [];
@endphp

<x-layouts.app :title="__('olympiad.roadmap.title')" :description="__('olympiad.roadmap.subtitle')">
    <x-site.olympiad-shell active="roadmap">
        <x-site.page-hero :eyebrow="__('site.olympiad.title')" :title="__('olympiad.roadmap.title')" :subtitle="__('olympiad.roadmap.subtitle')" />

        {{-- Four phases --}}
        <x-site.section id="phases" :title="__('olympiad.roadmap.phases_title')" :subtitle="__('olympiad.roadmap.phases_subtitle')">
            <ol class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                @foreach (__('olympiad.roadmap.phases') as $phase)
                    <li data-reveal style="--reveal-index: {{ $loop->index }}" class="relative flex flex-col rounded-[1.5rem] bg-surface p-6 shadow-card ring-1 ring-line">
                        <div class="flex items-center justify-between">
                            <span class="grid size-11 place-items-center rounded-2xl bg-ink text-lg font-bold text-canvas">{{ Localization::digits($loop->iteration) }}</span>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $phase['tier'] ? $tierStyles[$phase['tier']] : 'bg-surface-muted text-ink-muted ring-1 ring-line' }}">
                                {{ $phase['tier'] ? __("olympiad.tiers.{$phase['tier']}.name") : __('olympiad.roadmap.all_tiers') }}
                            </span>
                        </div>
                        <h3 class="mt-4 text-xl font-bold text-ink">{{ $phase['name'] }}</h3>
                        <ul class="mt-3 grid flex-1 gap-2 text-sm leading-relaxed text-ink-muted">
                            @foreach ($phase['points'] as $point)
                                <li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-brand" />{{ $point }}</li>
                            @endforeach
                        </ul>
                        <p class="mt-4 flex items-center gap-2 border-t border-line pt-3 text-sm font-semibold text-ink"><x-icon name="clock" class="size-4 text-accent-ink" />{{ $phase['duration'] }}</p>
                    </li>
                @endforeach
            </ol>
        </x-site.section>

        {{-- 26 weeks --}}
        <x-site.section id="weeks" :band="true" :title="__('olympiad.roadmap.weeks_title')" :subtitle="__('olympiad.roadmap.weeks_subtitle')">
            <div x-data="{ category: 'primary' }">
                <div role="group" class="mb-8 inline-flex rounded-full bg-surface p-1 ring-1 ring-line">
                    @foreach (OlympiadGuide::CATEGORIES as $value)
                        <button type="button" x-on:click="category = @js($value)" x-bind:aria-pressed="(category === @js($value)).toString()" x-bind:class="category === @js($value) ? 'bg-brand text-brand-ink shadow-card' : 'text-ink-muted hover:text-ink'" class="inline-flex min-h-10 cursor-pointer items-center rounded-full px-4 text-sm font-semibold transition">{{ __("olympiad.categories.{$value}") }}</button>
                    @endforeach
                </div>

                {{-- Phase strip --}}
                <div class="mb-8 overflow-x-auto">
                    <div class="grid min-w-[40rem] grid-cols-[repeat(26,minmax(0,1fr))] gap-1">
                        @foreach ($roadmap['phases'] ?? [] as $index => [$from, $to])
                            <div class="rounded-xl bg-gradient-to-r p-2.5 text-white {{ $phaseColors[$index] ?? 'from-teal-700 to-teal-900' }}" style="grid-column: {{ $from }} / {{ $to + 1 }}">
                                <p class="truncate text-xs font-bold">{{ __("olympiad.roadmap.journey.{$index}") }}</p>
                                <p class="truncate text-[0.7rem] text-white/85">{{ __('olympiad.roadmap.weeks_range', ['from' => Localization::digits($from), 'to' => Localization::digits($to)]) }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>

                <ol class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @for ($week = 1; $week <= 26; $week++)
                        <li class="rounded-2xl bg-surface p-4 shadow-card ring-1 ring-line">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-sm font-bold text-ink">{{ __('olympiad.roadmap.week', ['n' => Localization::digits($week)]) }}</p>
                                @if (isset($events[$week]))
                                    <span class="inline-flex items-center gap-1 rounded-full bg-accent px-2.5 py-0.5 text-[0.7rem] font-bold text-on-accent"><x-icon name="flag" class="size-3" />{{ __("olympiad.roadmap.events.{$week}") }}</span>
                                @endif
                            </div>
                            @foreach (OlympiadGuide::CATEGORIES as $categoryKey)
                                <ul x-show="category === @js($categoryKey)" @if ($categoryKey !== 'primary') x-cloak @endif class="mt-2.5 grid gap-1.5">
                                    @foreach ($sessions[$categoryKey][$week] ?? [] as $session)
                                        <li class="flex items-start gap-2 text-sm text-ink-muted">
                                            <span class="mt-0.5 shrink-0 rounded-md px-1.5 py-0.5 text-[0.65rem] font-bold ring-1 {{ $kindStyles[$session['kind']] ?? $kindStyles['lesson'] }}">{{ __("olympiad.roadmap.kinds.{$session['kind']}") }}</span>
                                            <span>{{ $session['title'] }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endforeach
                        </li>
                    @endfor
                </ol>
            </div>
        </x-site.section>

        <section class="container-page grid gap-6 py-14 lg:grid-cols-2 lg:py-20">
            {{-- Mocks --}}
            <div id="mocks" class="scroll-mt-28 rounded-[1.75rem] bg-surface p-6 shadow-card ring-1 ring-line">
                <h2 class="text-2xl font-bold text-ink">{{ __('olympiad.roadmap.mocks_title') }}</h2>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="text-xs text-ink-subtle">
                                @foreach (__('olympiad.roadmap.mocks_head') as $heading)
                                    <th scope="col" class="border-b border-line pb-2 font-semibold">{{ $heading }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach (__('olympiad.roadmap.mocks') as [$mock, $when, $format])
                                <tr class="align-top">
                                    <th scope="row" class="border-b border-line py-3 pr-3 font-bold text-ink">{{ $mock }}</th>
                                    <td class="border-b border-line py-3 pr-3 whitespace-nowrap text-ink-muted">{{ $when }}</td>
                                    <td class="border-b border-line py-3 text-ink-muted">{{ $format }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-6 rounded-2xl bg-accent-soft p-4">
                    <p class="font-bold text-ink">{{ __('olympiad.roadmap.short_title') }}</p>
                    <p class="mt-1 text-sm leading-relaxed text-ink-muted">{{ __('olympiad.roadmap.short_body') }}</p>
                </div>
            </div>

            {{-- Weekly rhythm --}}
            <div id="rhythm" class="scroll-mt-28 rounded-[1.75rem] bg-surface p-6 shadow-card ring-1 ring-line">
                <h2 class="text-2xl font-bold text-ink">{{ __('olympiad.roadmap.rhythm_title') }}</h2>
                <ol class="mt-4 grid gap-2 sm:grid-cols-2">
                    @foreach (__('olympiad.roadmap.rhythm') as [$day, $focus])
                        <li @class(['flex min-h-12 items-center gap-3 rounded-2xl px-3 py-2 ring-1', 'bg-accent-soft ring-accent/25 sm:col-span-2' => $loop->last, 'bg-surface-muted ring-line' => ! $loop->last])>
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-surface text-xs font-bold text-ink ring-1 ring-line">{{ $day }}</span>
                            <span class="text-sm font-semibold text-ink-muted">{{ $focus }}</span>
                        </li>
                    @endforeach
                </ol>
                <p class="mt-4 text-sm leading-relaxed text-ink-muted">{{ __('olympiad.roadmap.rhythm_note') }}</p>
            </div>
        </section>

        @if ($siteFeatures->enabled('courses') || $siteFeatures->enabled('books'))
            {{-- Call to action --}}
            <section class="container-page pb-16">
                <div class="relative overflow-hidden rounded-[2rem] bg-gradient-to-br from-teal-800 to-teal-950 p-8 text-white shadow-card sm:p-10">
                    <div aria-hidden="true" class="absolute -top-20 -right-20 size-72 rounded-full bg-coral-500/25 blur-3xl"></div>
                    <div class="relative max-w-2xl">
                        <h2 class="text-2xl font-bold sm:text-3xl">{{ __('olympiad.roadmap.cta_title') }}</h2>
                        <p class="mt-3 text-white/80">{{ __('olympiad.roadmap.cta_body') }}</p>
                        <div class="mt-6 flex flex-wrap gap-3">
                            @if ($siteFeatures->enabled('courses'))
                                <x-button :href="Localization::route('courses.index')" size="lg">{{ __('olympiad.roadmap.cta_courses') }} <x-icon name="arrow-right" class="size-5" /></x-button>
                            @endif
                            @if ($siteFeatures->enabled('books'))
                                <a href="{{ Localization::route('books.index') }}" class="inline-flex min-h-12 items-center gap-2 rounded-full px-6 font-semibold text-white ring-1 ring-white/40 transition hover:bg-white/10">{{ __('olympiad.roadmap.cta_books') }}</a>
                            @endif
                        </div>
                    </div>
                </div>
            </section>
        @endif
    </x-site.olympiad-shell>
</x-layouts.app>
