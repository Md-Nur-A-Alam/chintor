@use('App\Support\Localization')
@use('App\Support\OlympiadConcepts')

{{--
    Invitation to the free Math Olympiad guide: the headline numbers, the
    most frequent primary topics and the three ways in (guide, question
    bank, analysis).
--}}
@if ($olympiadStats && $olympiadStats['questions'] > 0)
    <x-site.section :eyebrow="$section['eyebrow']" :title="$section['title']" :subtitle="$section['subtitle']" :band="$section['band']" :action-url="Localization::route('olympiad.index')">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-[1.1fr_0.9fr]">
            <div data-reveal class="relative isolate overflow-hidden rounded-[2rem] bg-gradient-to-br from-teal-700 via-teal-800 to-teal-950 p-8 text-white shadow-card sm:p-10">
                <div aria-hidden="true" class="absolute -right-20 -bottom-20 -z-10 size-72 rounded-full bg-coral-500/30 blur-3xl"></div>
                <dl class="grid grid-cols-3 gap-4">
                    @foreach (['questions', 'years', 'topics'] as $key)
                        <div>
                            <dd class="text-4xl font-bold tabular-nums sm:text-5xl">
                                <span data-count-to="{{ $olympiadStats[$key] }}" data-count-decimals="0" data-count-grouping="0" data-count-bangla="{{ app()->getLocale() === 'bn' ? 1 : 0 }}">{{ Localization::digits($olympiadStats[$key]) }}</span>
                            </dd>
                            <dt class="mt-1 text-sm text-teal-100">{{ __("site.olympiad.stats.{$key}") }}</dt>
                        </div>
                    @endforeach
                </dl>

                @if ($olympiadStats['popular'] !== [])
                    <p class="mt-8 text-sm font-semibold text-coral-300">{{ __('site.olympiad.top_title') }}</p>
                    <ul class="mt-3 flex flex-wrap gap-2">
                        @foreach ($olympiadStats['popular'] as $concept)
                            <li><a href="{{ Localization::route('olympiad.topics.show', ['concept' => $concept]) }}" class="inline-flex min-h-10 items-center rounded-full bg-white/10 px-4 text-sm font-semibold ring-1 ring-white/20 transition hover:bg-white/20">{{ OlympiadConcepts::name($concept) }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="grid grid-cols-1 gap-4">
                @foreach ([
                    ['route' => 'olympiad.index', 'icon' => 'target', 'title' => __('site.olympiad.title'), 'body' => __('site.olympiad.how_title')],
                    ['route' => 'olympiad.questions', 'icon' => 'file', 'title' => __('site.olympiad.questions_title'), 'body' => __('site.olympiad.questions_subtitle')],
                    ['route' => 'olympiad.analysis', 'icon' => 'layers', 'title' => __('site.olympiad.analysis_title'), 'body' => __('site.olympiad.summary_title')],
                ] as $link)
                    <x-reveal :index="$loop->index">
                        <a href="{{ Localization::route($link['route']) }}" class="group flex items-center gap-4 rounded-[1.5rem] bg-surface p-5 shadow-card ring-1 ring-line transition hover:-translate-y-0.5 hover:ring-line-strong">
                            <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-accent-soft text-accent-ink transition group-hover:scale-110"><x-icon :name="$link['icon']" class="size-6" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="block font-bold text-ink">{{ $link['title'] }}</span>
                                <span class="block truncate text-sm text-ink-muted">{{ $link['body'] }}</span>
                            </span>
                            <x-icon name="arrow-right" class="size-5 shrink-0 text-accent-ink transition-transform group-hover:translate-x-1" />
                        </a>
                    </x-reveal>
                @endforeach
            </div>
        </div>
    </x-site.section>
@endif
