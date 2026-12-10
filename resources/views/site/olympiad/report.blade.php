@use('App\Support\Localization')
@use('App\Support\OlympiadGuide')

{{--
    Statistics report drawn in the browser from OlympiadGuide::reportPayload():
    key numbers and findings, area shares by round or year (Primary and
    Junior side by side), what comes at each question number, the topic
    ranking with detail, the coverage curve, and the method's limits.
--}}
@php
    $areaViews = ['all' => __('olympiad.report.areas.all')]
        + collect(['selection', 'regional', 'national'])->mapWithKeys(fn (string $round): array => [$round => __("site.olympiad.rounds.{$round}.name")])->all()
        + collect($report['years'])->mapWithKeys(fn (string $year): array => [$year => Localization::digits($year)])->all();
    $card = 'scroll-mt-28 rounded-[1.75rem] bg-surface p-5 shadow-card ring-1 ring-line sm:p-7';
    $chip = 'inline-flex min-h-9 cursor-pointer items-center rounded-full px-3 text-sm font-semibold ring-1 transition';
@endphp

<x-layouts.app :title="__('olympiad.report.title')" :description="__('olympiad.report.subtitle')">
    <x-site.olympiad-shell active="report">
        <x-site.page-hero :eyebrow="__('site.olympiad.title')" :title="__('olympiad.report.title')" :subtitle="__('olympiad.report.subtitle')" />

        <div
            class="container-page grid gap-8 py-10 lg:py-14"
            x-data="olympiadReport(@js(['report' => $report, 'locale' => app()->getLocale(), 'questionsUrl' => Localization::route('olympiad.questions')]))"
        >
            <noscript><p class="rounded-2xl bg-accent-soft p-4 text-ink">{{ __('olympiad.report.no_script') }}</p></noscript>

            {{-- Category and key numbers --}}
            <div class="flex flex-wrap items-center gap-3">
                <span class="text-sm font-semibold text-ink-muted">{{ __('olympiad.report.for') }}</span>
                <div role="group" class="inline-flex rounded-full bg-surface-muted p-1 ring-1 ring-line">
                    @foreach (OlympiadGuide::CATEGORIES as $value)
                        <button type="button" x-on:click="category = @js($value); openConcept = null" x-bind:aria-pressed="(category === @js($value)).toString()" x-bind:class="category === @js($value) ? 'bg-brand text-brand-ink shadow-card' : 'text-ink-muted hover:text-ink'" class="inline-flex min-h-10 cursor-pointer items-center rounded-full px-4 text-sm font-semibold transition">{{ __("olympiad.categories.{$value}") }}</button>
                    @endforeach
                </div>
            </div>

            <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                @foreach (['printed' => 'digits(c.printed)', 'distinct' => 'digits(c.distinct)', 'papers' => 'digits(c.papers)', 'top20' => 'pct(c.coverage[19][0])'] as $key => $expression)
                    <div class="rounded-[1.5rem] bg-surface p-5 shadow-card ring-1 ring-line">
                        <dd class="text-3xl font-bold text-ink tabular-nums sm:text-4xl" x-text="{{ $expression }}"></dd>
                        <dt class="mt-1 text-sm text-ink-muted">{{ __("olympiad.report.kpis.{$key}") }}</dt>
                    </div>
                @endforeach
            </dl>

            <div class="grid gap-4 md:grid-cols-3">
                <div class="rounded-[1.5rem] bg-gradient-to-br from-teal-800 to-teal-950 p-6 text-white shadow-card">
                    <p class="text-4xl font-bold tabular-nums" x-text="findings.leadPct"></p>
                    <p class="mt-2 font-bold" x-text="@js(__('olympiad.report.findings.lead')).replace(':a', findings.leadA).replace(':b', findings.leadB)"></p>
                    <p class="mt-1 text-sm text-white/80">{{ __('olympiad.report.findings.lead_body') }}</p>
                </div>
                <div class="rounded-[1.5rem] bg-gradient-to-br from-coral-600 to-coral-800 p-6 text-white shadow-card">
                    <p class="text-4xl font-bold tabular-nums" x-text="findings.geoLast"></p>
                    <p class="mt-2 font-bold">{{ __('olympiad.report.findings.geo') }}</p>
                    <p class="mt-1 text-sm text-white/85" x-text="@js(__('olympiad.report.findings.geo_body')).replace(':pct%', findings.geoFirst)"></p>
                </div>
                <div class="rounded-[1.5rem] bg-surface p-6 shadow-card ring-1 ring-line">
                    <p class="text-4xl font-bold text-accent-ink tabular-nums" x-text="findings.mustNational"></p>
                    <p class="mt-2 font-bold text-ink">{{ __('olympiad.report.findings.must') }}</p>
                    <p class="mt-1 text-sm text-ink-muted" x-text="@js(__('olympiad.report.findings.must_body')).replace(':pct%', findings.mustAll)"></p>
                </div>
            </div>

            {{-- Areas --}}
            <section id="areas" class="{{ $card }}">
                <h2 class="text-2xl font-bold text-ink">{{ __('olympiad.report.areas.title') }}</h2>
                <p class="mt-1 text-ink-muted">{{ __('olympiad.report.areas.hint') }}</p>
                <div class="mt-4 flex flex-wrap gap-1.5">
                    @foreach ($areaViews as $key => $label)
                        <button type="button" x-on:click="view = @js((string) $key)" x-bind:aria-pressed="(view === @js((string) $key)).toString()" x-bind:class="view === @js((string) $key) ? 'bg-brand text-brand-ink ring-brand' : 'bg-surface text-ink-muted ring-line hover:text-ink'" class="{{ $chip }}">{{ $label }}</button>
                    @endforeach
                </div>
                <div class="mt-4 flex flex-wrap gap-4 text-xs font-semibold text-ink-muted">
                    <span class="inline-flex items-center gap-1.5"><i class="h-2.5 w-5 rounded-full bg-accent"></i>{{ __('site.olympiad.categories.primary.name') }}</span>
                    <span class="inline-flex items-center gap-1.5"><i class="h-2.5 w-5 rounded-full bg-brand"></i>{{ __('site.olympiad.categories.junior.name') }}</span>
                </div>
                <ul class="mt-5 grid gap-4">
                    <template x-for="area in areaKeys" x-bind:key="area">
                        <li class="grid gap-1.5 sm:grid-cols-[10rem_1fr] sm:items-center sm:gap-4">
                            <span class="flex items-center gap-2 font-semibold text-ink">
                                <span x-text="r.areas[area]"></span>
                                <span x-show="c.areas[area].trend === 'up'" class="text-brand" title="{{ __('olympiad.report.ranking.up') }}"><x-icon name="trending-up" class="size-4" /></span>
                                <span x-show="c.areas[area].trend === 'down'" class="text-accent-ink" title="{{ __('olympiad.report.ranking.down') }}"><x-icon name="trending-down" class="size-4" /></span>
                            </span>
                            <span class="grid gap-1">
                                @foreach (['primary' => 'bg-accent', 'junior' => 'bg-brand'] as $categoryKey => $color)
                                    <span class="flex items-center gap-2">
                                        <span class="h-3.5 flex-1 overflow-hidden rounded-full bg-surface-muted">
                                            <span class="block h-full rounded-full transition-[width] duration-500 {{ $color }}" x-bind:style="`width: ${areaValue(@js($categoryKey), area) / areaMax * 100}%`"></span>
                                        </span>
                                        <span class="w-12 text-right text-xs font-semibold text-ink-muted tabular-nums" x-text="pct(areaValue(@js($categoryKey), area))"></span>
                                    </span>
                                @endforeach
                            </span>
                        </li>
                    </template>
                </ul>
            </section>

            {{-- Question-number slots --}}
            <section id="slots" class="{{ $card }}">
                <h2 class="text-2xl font-bold text-ink">{{ __('olympiad.report.slots.title') }}</h2>
                <p class="mt-1 text-ink-muted">{{ __('olympiad.report.slots.hint') }}</p>
                <div class="mt-5 overflow-x-auto">
                    <table class="w-full min-w-[34rem] border-separate border-spacing-1 text-sm">
                        <thead>
                            <tr>
                                <th scope="col" class="text-left text-xs font-semibold text-ink-subtle">{{ __('olympiad.report.slots.area') }} \ {{ __('olympiad.report.slots.number') }}</th>
                                <template x-for="(slot, i) in c.slots" x-bind:key="i">
                                    <th scope="col" class="text-center text-xs font-semibold text-ink-subtle" x-text="digits(i + 1)"></th>
                                </template>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="area in Object.keys(r.areas)" x-bind:key="area">
                                <tr>
                                    <th scope="row" class="pr-2 text-left font-semibold whitespace-nowrap text-ink" x-text="r.areas[area]"></th>
                                    <template x-for="(slot, i) in c.slots" x-bind:key="area + i">
                                        <td class="h-10 rounded-md text-center text-xs font-semibold tabular-nums ring-1 ring-line" x-bind:style="`background-color: color-mix(in oklab, var(--brand) ${Math.round(slotAlpha(slot[area] ?? 0) * 100)}%, transparent)`" x-bind:class="slotAlpha(slot[area] ?? 0) > 0.55 ? 'text-brand-ink' : 'text-ink'" x-text="pct(slot[area] ?? 0)"></td>
                                    </template>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Topic ranking --}}
            <section id="ranking" class="{{ $card }}">
                <h2 class="text-2xl font-bold text-ink">{{ __('olympiad.report.ranking.title') }}</h2>
                <p class="mt-1 text-ink-muted">{{ __('olympiad.report.ranking.hint') }}</p>
                <div class="mt-4 flex flex-wrap gap-1.5">
                    @foreach (__('olympiad.report.ranking.sorts') as $key => $label)
                        <button type="button" x-on:click="sort = @js($key)" x-bind:aria-pressed="(sort === @js($key)).toString()" x-bind:class="sort === @js($key) ? 'bg-brand text-brand-ink ring-brand' : 'bg-surface text-ink-muted ring-line hover:text-ink'" class="{{ $chip }}">{{ $label }}</button>
                    @endforeach
                </div>

                <ol class="mt-5 grid gap-1.5">
                    <template x-for="(key, index) in shown" x-bind:key="key">
                        <li>
                            <button type="button" x-on:click="openConcept = openConcept === key ? null : key" x-bind:aria-expanded="(openConcept === key).toString()" class="grid w-full cursor-pointer grid-cols-[1.75rem_minmax(0,11rem)_1fr_auto] items-center gap-3 rounded-xl px-2 py-2 text-left transition hover:bg-surface-muted sm:grid-cols-[2rem_minmax(0,14rem)_1fr_3.5rem_7rem]">
                                <span class="text-sm font-bold text-ink-subtle tabular-nums" x-text="digits(index + 1)"></span>
                                <span class="truncate font-semibold text-ink" x-text="r.concepts[key].name"></span>
                                <span class="h-2.5 overflow-hidden rounded-full bg-surface-muted"><span class="block h-full rounded-full bg-accent transition-[width] duration-500" x-bind:style="`width: ${sortValue(key) / rankMax * 100}%`"></span></span>
                                <span class="text-right text-sm font-semibold text-ink-muted tabular-nums" x-text="pct(sortValue(key))"></span>
                                <span class="hidden items-center justify-end gap-1.5 text-xs font-semibold sm:flex">
                                    <span x-show="c.concepts[key].trend === 'up'" class="inline-flex items-center gap-1 text-brand"><x-icon name="trending-up" class="size-3.5" />{{ __('olympiad.report.ranking.up') }}</span>
                                    <span x-show="c.concepts[key].trend === 'down'" class="inline-flex items-center gap-1 text-accent-ink"><x-icon name="trending-down" class="size-3.5" />{{ __('olympiad.report.ranking.down') }}</span>
                                    @foreach (OlympiadGuide::BANDS as $band)
                                        <span x-show="c.concepts[key].trend === 'flat' && c.concepts[key].band === @js($band)" class="text-ink-subtle">{{ __("olympiad.bands.{$band}") }}</span>
                                    @endforeach
                                </span>
                            </button>

                            <div x-show="openConcept === key" x-transition.opacity.duration.200ms class="mx-2 mt-1 mb-3 grid gap-5 rounded-2xl bg-surface-muted p-5 ring-1 ring-line lg:grid-cols-[1fr_1.2fr]">
                                <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                                    <div><dt class="text-xs text-ink-subtle">{{ __('olympiad.report.ranking.rows.share') }}</dt><dd class="font-bold text-ink tabular-nums" x-text="pct(c.concepts[key].share)"></dd></div>
                                    <div><dt class="text-xs text-ink-subtle">{{ __('olympiad.report.ranking.rows.range') }}</dt><dd class="font-bold text-ink tabular-nums" x-text="pct(c.concepts[key].ci[0]) + ' – ' + pct(c.concepts[key].ci[1])"></dd></div>
                                    <div><dt class="text-xs text-ink-subtle">{{ __('olympiad.report.ranking.rows.presence') }}</dt><dd class="font-bold text-ink tabular-nums" x-text="pct(c.concepts[key].presence)"></dd></div>
                                    <div><dt class="text-xs text-ink-subtle">{{ __('olympiad.report.ranking.rows.main') }}</dt><dd class="font-bold text-ink tabular-nums" x-text="pct(c.concepts[key].main)"></dd></div>
                                    <div><dt class="text-xs text-ink-subtle">{{ __('olympiad.report.ranking.rows.national') }}</dt><dd class="font-bold text-ink tabular-nums" x-text="digits(c.concepts[key].national[0]) + '/' + digits(c.concepts[key].national[1])"></dd></div>
                                    <div>
                                        <dt class="text-xs text-ink-subtle">{{ __('olympiad.report.ranking.rows.place') }}</dt>
                                        @foreach (['early', 'middle', 'late', 'unknown'] as $place)
                                            <dd x-show="place(c.concepts[key].place) === @js($place)" class="font-bold text-ink">{{ __("olympiad.report.ranking.places.{$place}") }}</dd>
                                        @endforeach
                                    </div>
                                    <div><dt class="text-xs text-ink-subtle">{{ __('olympiad.report.ranking.rows.years') }}</dt><dd class="font-bold text-ink tabular-nums" x-text="digits(c.concepts[key].years_seen) + '/' + digits(r.years.length)"></dd></div>
                                </dl>
                                <div>
                                    <p class="text-xs font-bold tracking-wide text-ink-subtle">{{ __('olympiad.report.ranking.per_year') }}</p>
                                    <div class="mt-3 flex h-28 items-end gap-2">
                                        <template x-for="year in r.years" x-bind:key="year">
                                            <div class="flex flex-1 flex-col items-center gap-1">
                                                <span class="text-[0.65rem] font-semibold text-ink-muted tabular-nums" x-text="pct(c.concepts[key].per_year[year] ?? 0)"></span>
                                                <span class="w-full rounded-t-md bg-brand" x-bind:style="`height: ${(c.concepts[key].per_year[year] ?? 0) / yearMax(key) * 72}px`"></span>
                                                <span class="text-[0.65rem] text-ink-subtle tabular-nums" x-text="digits(year)"></span>
                                            </div>
                                        </template>
                                    </div>
                                    <template x-if="r.tips[key]">
                                        <div class="mt-4 grid gap-2 text-sm">
                                            <p class="rounded-xl bg-brand-soft p-3 text-ink"><span class="font-bold text-brand">{{ __('olympiad.report.ranking.how') }}:</span> <span x-text="r.tips[key].how"></span></p>
                                            <p class="rounded-xl bg-accent-soft p-3 text-ink"><span class="font-bold text-accent-ink">{{ __('olympiad.report.ranking.trap') }}:</span> <span x-text="r.tips[key].trap"></span></p>
                                        </div>
                                    </template>
                                    <a x-bind:href="conceptLink(key)" class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-accent-ink hover:underline">{{ __('olympiad.report.ranking.questions') }} <x-icon name="arrow-right" class="size-4" /></a>
                                </div>
                            </div>
                        </li>
                    </template>
                </ol>
                <button type="button" x-on:click="showAll = ! showAll" class="mt-4 inline-flex min-h-10 cursor-pointer items-center rounded-full bg-surface px-4 text-sm font-semibold text-ink ring-1 ring-line hover:ring-line-strong" x-text="showAll ? @js(__('olympiad.report.ranking.show_top')) : @js(__('olympiad.report.ranking.show_all')).replace(':count', digits(ranked.length))"></button>
            </section>

            {{-- Coverage --}}
            <section id="coverage" class="{{ $card }}">
                <h2 class="text-2xl font-bold text-ink">{{ __('olympiad.report.coverage.title') }}</h2>
                <p class="mt-1 text-ink-muted">{{ __('olympiad.report.coverage.hint') }}</p>

                <div class="mt-5 grid grid-cols-1 gap-6 lg:grid-cols-[1fr_17rem]">
                    <div>
                        <svg viewBox="0 0 600 250" class="w-full" role="img" aria-label="{{ __('olympiad.report.coverage.title') }}">
                            @foreach ([0, 0.25, 0.5, 0.75, 1] as $tick)
                                <line x1="40" x2="580" y1="{{ 10 + 210 * (1 - $tick) }}" y2="{{ 10 + 210 * (1 - $tick) }}" stroke="var(--line)" stroke-width="1" />
                                <text x="34" y="{{ 14 + 210 * (1 - $tick) }}" text-anchor="end" font-size="11" fill="var(--ink-subtle)">{{ Localization::digits($tick * 100) }}%</text>
                            @endforeach
                            <line x-bind:x1="markerX" x-bind:x2="markerX" y1="10" y2="220" stroke="var(--ink-subtle)" stroke-dasharray="4 4" />
                            <path x-bind:d="line('full')" fill="none" stroke="var(--brand)" stroke-width="2.5" stroke-linejoin="round" />
                            <path x-bind:d="line('main')" fill="none" stroke="var(--accent)" stroke-width="2.5" stroke-linejoin="round" />
                            <path x-bind:d="line('test')" fill="none" stroke="var(--ink-muted)" stroke-width="2" stroke-dasharray="6 4" stroke-linejoin="round" />
                            <text x="310" y="244" text-anchor="middle" font-size="11" fill="var(--ink-subtle)">{{ __('olympiad.report.coverage.axis') }}</text>
                        </svg>
                        <div class="mt-2 flex flex-wrap gap-4 text-xs font-semibold text-ink-muted">
                            <span class="inline-flex items-center gap-1.5"><i class="h-0.5 w-6 bg-accent"></i>{{ __('olympiad.report.coverage.legend_main') }}</span>
                            <span class="inline-flex items-center gap-1.5"><i class="h-0.5 w-6 bg-brand"></i>{{ __('olympiad.report.coverage.legend_full') }}</span>
                            <span class="inline-flex items-center gap-1.5"><i class="h-0.5 w-6 border-t-2 border-dashed border-ink-muted"></i>{{ __('olympiad.report.coverage.legend_test') }}</span>
                        </div>
                    </div>
                    <div class="grid content-start gap-4">
                        <label class="grid gap-2">
                            <span class="text-sm font-semibold text-ink" x-text="@js(__('olympiad.report.coverage.top')).replace(':n', digits(Math.min(n, topicCount)))"></span>
                            <input type="range" min="1" x-bind:max="topicCount" x-model.number="n" class="w-full accent-[var(--accent)]" aria-label="{{ __('olympiad.report.coverage.slider') }}">
                        </label>
                        @foreach (['main' => 'text-accent-ink', 'full' => 'text-brand', 'test' => 'text-ink-muted'] as $kind => $color)
                            <div class="rounded-2xl bg-surface-muted p-4">
                                <p class="text-3xl font-bold tabular-nums {{ $color }}" x-text="pct(reading(@js($kind)))"></p>
                                <p class="mt-1 text-sm text-ink-muted">{{ __("olympiad.report.coverage.{$kind}") }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- Method --}}
            <section id="method" class="{{ $card }}">
                <h2 class="text-2xl font-bold text-ink">{{ __('olympiad.report.method.title') }}</h2>
                <ul class="mt-4 grid gap-3 text-ink-muted">
                    @foreach (__('olympiad.report.method.items', [
                        'years' => Localization::digits($yearsCount),
                        'samples' => Localization::digits($method['samples'] ?? 0),
                        'printed' => Localization::digits($method['printed'] ?? 0),
                        'unchecked' => Localization::digits($method['unchecked'] ?? 0),
                    ]) as $item)
                        <li class="flex gap-3"><x-icon name="shield" class="mt-0.5 size-5 shrink-0 text-brand" />{{ $item }}</li>
                    @endforeach
                </ul>
                <div class="mt-6 flex flex-wrap gap-3">
                    <x-button :href="Localization::route('olympiad.analysis')">{{ __('olympiad.report.full') }} <x-icon name="arrow-right" class="size-5" /></x-button>
                    <x-button :href="Localization::route('olympiad.questions')" variant="secondary">{{ __('site.olympiad.browse_questions') }}</x-button>
                </div>
            </section>
        </div>
    </x-site.olympiad-shell>
</x-layouts.app>
