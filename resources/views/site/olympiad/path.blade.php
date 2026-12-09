@use('App\Support\Localization')
@use('App\Support\OlympiadGuide')

{{--
    Learning path (blueprint): the topics of a category stage by stage, in
    the order they build on each other. Opening a topic shows what it needs
    first, questions to think about, a hands-on idea, the usual mistake and
    real past questions to practise at three levels.
--}}
@php
    $tierDots = ['must' => 'bg-accent', 'should' => 'bg-brand', 'good' => 'bg-amber-400'];
    $tierStyles = ['must' => 'bg-accent text-on-accent', 'should' => 'bg-brand text-brand-ink', 'good' => 'bg-amber-400 text-amber-950'];
    $practiceUrl = fn (array $codes): string => Localization::route('olympiad.questions', ['code' => $codes, 'repeats' => 1]);
    $topicsUrl = fn (string $category, array $concepts): string => Localization::route('olympiad.questions', ['category' => [$category], 'topic' => $concepts]);
@endphp

<x-layouts.app :title="__('olympiad.path.title')" :description="__('olympiad.path.subtitle')">
    <x-site.olympiad-shell active="path">
        <x-site.page-hero :eyebrow="__('site.olympiad.title')" :title="__('olympiad.path.title')" :subtitle="__('olympiad.path.subtitle')" />

        <div class="container-page py-10 lg:py-14" x-data="olympiadPath(@js(['cards' => [], 'category' => $category, 'questionsUrl' => '']))">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div role="group" aria-label="{{ __('olympiad.bank.categories') }}" class="inline-flex rounded-full bg-surface-muted p-1 ring-1 ring-line">
                    @foreach (OlympiadGuide::CATEGORIES as $value)
                        <button type="button" x-on:click="setCategory(@js($value))" x-bind:aria-pressed="(category === @js($value)).toString()" x-bind:class="category === @js($value) ? 'bg-brand text-brand-ink shadow-card' : 'text-ink-muted hover:text-ink'" class="inline-flex min-h-10 cursor-pointer items-center rounded-full px-4 text-sm font-semibold transition">
                            {{ __("olympiad.categories.{$value}") }}
                        </button>
                    @endforeach
                </div>
                <p class="flex flex-wrap items-center gap-3 text-xs font-semibold text-ink-muted">
                    <span>{{ __('olympiad.path.legend') }}:</span>
                    @foreach (OlympiadGuide::TIERS as $tier)
                        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full {{ $tierDots[$tier] }}"></span>{{ __("olympiad.tiers.{$tier}.name") }}</span>
                    @endforeach
                </p>
            </div>

            @foreach (OlympiadGuide::CATEGORIES as $categoryKey)
                @php($byStage = collect($cards[$categoryKey])->groupBy('stage'))
                <ol x-show="category === @js($categoryKey)" @if ($categoryKey !== $category) x-cloak @endif class="relative mt-10 grid gap-6 before:absolute before:top-4 before:bottom-4 before:left-5 before:w-0.5 before:rounded-full before:bg-gradient-to-b before:from-accent before:via-brand before:to-amber-400 sm:before:left-6">
                    @foreach ($stages[$categoryKey] as $index => $stage)
                        @php($topics = $byStage->get($index, collect()))
                        <li class="relative pl-14 sm:pl-18" data-reveal>
                            <span class="absolute top-1 left-0 grid size-10 place-items-center rounded-full bg-surface-raised text-base font-bold text-ink shadow-card ring-2 ring-accent sm:size-12 sm:text-lg">{{ Localization::digits($index + 1) }}</span>
                            <div class="rounded-[1.5rem] bg-surface p-5 shadow-card ring-1 ring-line sm:p-6">
                                <div class="flex flex-wrap items-baseline justify-between gap-2">
                                    <h2 class="text-xl font-bold text-ink">
                                        <span class="text-sm font-semibold text-accent-ink">{{ __('olympiad.path.stage', ['n' => Localization::digits($index + 1)]) }} ·</span>
                                        {{ $stage['name'] }}
                                    </h2>
                                    <span class="text-sm text-ink-subtle">{{ __('olympiad.path.topics', ['count' => Localization::digits($topics->count())]) }}</span>
                                </div>
                                <p class="mt-1 text-ink-muted">{{ $stage['note'] }}</p>

                                <div class="mt-4 grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                                    @foreach ($topics as $topic)
                                        <button
                                            type="button"
                                            id="topic-{{ $topic['id'] }}"
                                            x-on:click="toggle(@js($topic['id']))"
                                            x-bind:aria-expanded="(open === @js($topic['id'])).toString()"
                                            aria-controls="detail-{{ $topic['id'] }}"
                                            x-bind:class="open === @js($topic['id']) ? 'bg-ink/[0.05] ring-accent dark:bg-white/[0.06]' : 'ring-line hover:ring-line-strong'"
                                            class="flex min-h-14 cursor-pointer scroll-mt-32 items-center gap-3 rounded-2xl bg-surface px-3.5 py-2.5 text-left ring-1 transition"
                                        >
                                            <span class="size-2.5 shrink-0 rounded-full {{ $tierDots[$topic['tier']] }}" aria-hidden="true"></span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block text-sm leading-snug font-semibold text-ink">{{ $topic['name'] }}</span>
                                                <span class="block text-xs text-ink-subtle">{{ __("olympiad.tiers.{$topic['tier']}.name") }} · {{ __('olympiad.topic_map.class', ['cls' => $topic['cls']]) }}</span>
                                            </span>
                                            <span class="shrink-0 text-ink-subtle transition" x-bind:class="open === @js($topic['id']) && 'rotate-180'"><x-icon name="chevron-down" class="size-4" /></span>
                                        </button>
                                    @endforeach
                                </div>

                                @foreach ($topics as $topic)
                                    <div id="detail-{{ $topic['id'] }}" x-show="open === @js($topic['id'])" x-cloak x-transition.opacity.duration.200ms class="mt-4 rounded-2xl bg-surface-muted p-5 ring-1 ring-line">
                                        <div class="flex flex-wrap items-start justify-between gap-3">
                                            <div>
                                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold {{ $tierStyles[$topic['tier']] }}">{{ __("olympiad.tiers.{$topic['tier']}.name") }}</span>
                                                <h3 class="mt-2 text-lg font-bold text-ink">{{ $topic['name'] }}</h3>
                                            </div>
                                            @if ($topic['concepts'] !== [])
                                                <a href="{{ $topicsUrl($categoryKey, $topic['concepts']) }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-accent-ink hover:underline">{{ __('olympiad.topic_map.questions') }} <x-icon name="arrow-right" class="size-4" /></a>
                                            @endif
                                        </div>

                                        <div class="mt-4 grid gap-5 lg:grid-cols-2">
                                            <div>
                                                <p class="text-xs font-bold tracking-wide text-ink-subtle">{{ __('olympiad.topic_map.learn') }}</p>
                                                <ul class="mt-2 grid gap-1.5 text-sm leading-relaxed text-ink-muted">
                                                    @foreach ($topic['points'] as $point)
                                                        <li class="flex gap-2"><span class="mt-2 size-1.5 shrink-0 rounded-full bg-accent" aria-hidden="true"></span>{{ $point }}</li>
                                                    @endforeach
                                                </ul>

                                                <p class="mt-5 text-xs font-bold tracking-wide text-ink-subtle">{{ __('olympiad.path.pre') }}</p>
                                                @if ($topic['pre'] === [])
                                                    <p class="mt-2 text-sm text-ink-muted">{{ __('olympiad.path.no_pre') }}</p>
                                                @else
                                                    <div class="mt-2 flex flex-wrap gap-1.5">
                                                        @foreach ($topic['pre'] as $pre)
                                                            <button type="button" x-on:click="open = @js($pre['id']); $nextTick(() => document.getElementById(@js('topic-'.$pre['id'])).scrollIntoView({ behavior: 'smooth', block: 'center' }))" class="inline-flex min-h-8 cursor-pointer items-center gap-1 rounded-full bg-surface px-3 text-xs font-semibold text-ink-muted ring-1 ring-line hover:text-ink">
                                                                <x-icon name="arrow-right" class="size-3.5 rotate-180" /> {{ $pre['name'] }}
                                                            </button>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="grid content-start gap-4">
                                                @if ($topic['ask'] !== [])
                                                    <div>
                                                        <p class="text-xs font-bold tracking-wide text-ink-subtle">{{ __('olympiad.path.ask') }}</p>
                                                        <ul class="mt-2 grid gap-1.5 text-sm leading-relaxed text-ink-muted">
                                                            @foreach ($topic['ask'] as $question)
                                                                <li class="flex gap-2"><x-icon name="help" class="mt-0.5 size-4 shrink-0 text-brand" />{{ $question }}</li>
                                                            @endforeach
                                                        </ul>
                                                    </div>
                                                @endif
                                                @if ($topic['activity'])
                                                    <p class="rounded-xl bg-brand-soft p-3 text-sm text-ink"><span class="font-bold text-brand">{{ __('olympiad.path.activity') }}:</span> {{ $topic['activity'] }}</p>
                                                @endif
                                                @if ($topic['trap'])
                                                    <p class="rounded-xl bg-accent-soft p-3 text-sm text-ink"><span class="font-bold text-accent-ink">{{ __('olympiad.path.trap') }}:</span> {{ $topic['trap'] }}</p>
                                                @endif
                                                @php($levels = array_filter($topic['practice']))
                                                @if ($levels !== [])
                                                    <div>
                                                        <p class="text-xs font-bold tracking-wide text-ink-subtle">{{ __('olympiad.path.practice') }}</p>
                                                        <div class="mt-2 flex flex-wrap gap-2">
                                                            @foreach ($levels as $level => $codes)
                                                                <a href="{{ $practiceUrl($codes) }}" class="inline-flex min-h-9 items-center gap-1.5 rounded-full bg-surface px-3 text-sm font-semibold text-ink ring-1 ring-line transition hover:ring-accent">
                                                                    {{ __('olympiad.path.practice_open', ['level' => __("olympiad.path.levels.{$level}"), 'count' => Localization::digits(count($codes))]) }}
                                                                </a>
                                                            @endforeach
                                                        </div>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endforeach
        </div>
    </x-site.olympiad-shell>
</x-layouts.app>
