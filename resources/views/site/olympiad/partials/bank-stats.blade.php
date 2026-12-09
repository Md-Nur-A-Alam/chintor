@use('App\Support\Localization')
@use('App\Support\OlympiadConcepts')

{{--
    The question bank's analysis tab: how the filtered questions spread
    over topics (bars, grouped by area; the darker part counts questions
    where the topic is the main idea) and over years (share of each year).
    Every bar and cell links to the matching questions.
--}}
@php
    $topics = $analysis['topics'];
    $max = max([1, ...array_column($topics, 'all')]);
    $heatMax = max([0.0001, ...array_map(fn (array $row): float => max($row ?: [0]), $analysis['heat'] ?: [[0]])]);
@endphp

@if ($analysis['total'] === 0)
    <p class="rounded-[1.5rem] bg-surface p-10 text-center text-ink-muted ring-1 ring-line">{{ __('olympiad.bank.stats.empty') }}</p>
@else
    <section class="rounded-[1.5rem] bg-surface p-5 shadow-card ring-1 ring-line sm:p-6">
        <h2 class="text-xl font-bold text-ink">{{ __('olympiad.bank.stats.topics_title') }}</h2>
        <p class="mt-1 text-sm leading-relaxed text-ink-muted">{{ __('olympiad.bank.stats.topics_hint') }}</p>
        <div class="mt-3 flex flex-wrap items-center gap-4 text-xs text-ink-muted">
            <span class="inline-flex items-center gap-1.5"><i class="h-2.5 w-5 rounded-full bg-accent"></i> {{ __('olympiad.bank.stats.main') }}</span>
            <span class="inline-flex items-center gap-1.5"><i class="h-2.5 w-5 rounded-full bg-accent/30"></i> {{ __('olympiad.bank.stats.any') }}</span>
            <span>{{ __('olympiad.bank.stats.base', ['count' => Localization::digits($analysis['total'])]) }}</span>
        </div>

        <div class="mt-6 grid gap-6 md:grid-cols-2">
            @foreach (array_keys(OlympiadConcepts::AREAS) as $area)
                @php($rows = array_filter($topics, fn (string $concept): bool => OlympiadConcepts::areaOf($concept) === $area, ARRAY_FILTER_USE_KEY))
                @continue($rows === [])
                <div>
                    <h3 class="mb-2 text-sm font-bold tracking-wide text-ink-subtle">{{ OlympiadConcepts::areaName($area) }}</h3>
                    <ul class="grid gap-1">
                        @foreach ($rows as $concept => $count)
                            <li>
                                <a href="{{ Localization::route('olympiad.questions', $search->params(['topic' => array_values(array_unique([...$search->topics, $concept]))])) }}" class="group grid grid-cols-[minmax(0,9.5rem)_1fr_auto] items-center gap-3 rounded-lg px-2 py-1.5 transition hover:bg-surface-muted">
                                    <span @class(['truncate text-sm', 'font-bold text-ink' => in_array($concept, $search->topics, true), 'text-ink-muted group-hover:text-ink' => ! in_array($concept, $search->topics, true)])>{{ OlympiadConcepts::name($concept) }}</span>
                                    <span class="relative h-2.5 overflow-hidden rounded-full bg-surface-muted">
                                        <span class="absolute inset-y-0 left-0 rounded-full bg-accent/30" style="width: {{ round($count['all'] / $max * 100, 1) }}%"></span>
                                        <span class="absolute inset-y-0 left-0 rounded-full bg-accent" style="width: {{ round($count['main'] / $max * 100, 1) }}%"></span>
                                    </span>
                                    <span class="text-xs text-ink-muted tabular-nums">{{ Localization::digits($count['all']) }} <span class="text-ink-subtle">({{ Localization::digits($count['main']) }})</span></span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </section>

    @if ($analysis['heat'] !== [])
        <section class="mt-6 rounded-[1.5rem] bg-surface p-5 shadow-card ring-1 ring-line sm:p-6">
            <h2 class="text-xl font-bold text-ink">{{ __('olympiad.bank.stats.heat_title') }}</h2>
            <p class="mt-1 text-sm leading-relaxed text-ink-muted">{{ __('olympiad.bank.stats.heat_hint') }}</p>
            <div class="mt-5 overflow-x-auto">
                <table class="w-full min-w-[36rem] border-separate border-spacing-1 text-sm">
                    <thead>
                        <tr>
                            <th scope="col" class="text-left text-xs font-semibold text-ink-subtle">{{ __('olympiad.bank.stats.topic') }}</th>
                            @foreach ($analysis['years'] as $year)
                                <th scope="col" class="text-center text-xs font-semibold text-ink-subtle">
                                    {{ Localization::digits($year) }}
                                    <span class="block font-normal">{{ __('olympiad.bank.stats.year_total', ['count' => Localization::digits($analysis['year_totals'][$year])]) }}</span>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($analysis['heat'] as $concept => $row)
                            <tr>
                                <th scope="row" class="max-w-[11rem] truncate pr-2 text-left font-semibold text-ink">{{ OlympiadConcepts::name($concept) }}</th>
                                @foreach ($row as $year => $share)
                                    @php($alpha = $share > 0 ? 0.12 + 0.88 * $share / $heatMax : 0)
                                    <td class="p-0">
                                        <a
                                            href="{{ Localization::route('olympiad.questions', $search->params(['topic' => [$concept], 'year' => [$year], 'match' => null])) }}"
                                            title="{{ OlympiadConcepts::name($concept) }} · {{ Localization::digits($year) }}: {{ Localization::digits(round($share * 100)) }}%"
                                            @class([
                                                'grid h-9 place-items-center rounded-md text-xs font-semibold tabular-nums ring-1 ring-line transition hover:ring-2 hover:ring-focus',
                                                'text-on-accent' => $alpha > 0.55,
                                                'text-ink' => $alpha <= 0.55,
                                            ])
                                            style="background-color: color-mix(in oklab, var(--accent) {{ round($alpha * 100) }}%, transparent)"
                                        >{{ $share > 0 ? Localization::digits(round($share * 100)) : '·' }}</a>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endif
