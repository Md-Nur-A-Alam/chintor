@php
    $levelTone = [1 => 'bg-accent-soft text-accent-ink', 2 => 'bg-surface-muted text-ink-muted', 3 => 'bg-surface-muted text-ink-subtle'];
@endphp
<x-cse::layout :title="$subject['title']">
    <a href="{{ route('cse.planner') }}" class="text-sm font-semibold text-ink-muted hover:underline">← {{ __('cse::ui.guide.planner.back') }}</a>
    <h1 class="mt-2 text-2xl font-bold text-ink sm:text-3xl">{{ $subject['title'] }}</h1>
    <p class="mt-1 text-ink-muted">{{ \Illuminate\Support\Carbon::parse($subject['start'])->translatedFormat('j M') }} – {{ \Illuminate\Support\Carbon::parse($subject['end'])->translatedFormat('j M Y') }} · {{ __('cse::ui.guide.planner.days', ['count' => $subject['days']]) }}</p>

    <div class="mt-6 space-y-8">
        @foreach ($subject['dayList'] as $day)
            @php($topics = collect($subject['topics'])->where('day', $day['n']))
            <section>
                <h2 class="flex flex-wrap items-baseline gap-x-3 text-lg font-bold text-ink">
                    {{ __('cse::ui.guide.planner.day', ['number' => $day['n']]) }}
                    <span class="text-sm font-normal text-ink-muted">{{ \Illuminate\Support\Carbon::parse($day['date'])->translatedFormat('D, j M') }}@if ($day['date'] === $today) · <span class="font-semibold text-accent">{{ __('cse::ui.guide.planner.today') }}</span>@endif</span>
                </h2>
                <p class="text-sm text-ink-muted">{{ $day['label'] }}</p>

                <div class="mt-3 space-y-3">
                    @foreach ($topics as $topic)
                        <article class="rounded-card border border-line bg-surface p-4 shadow-card">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <h3 class="font-bold text-ink">{{ $topic['title'] }}</h3>
                                <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $levelTone[$topic['level']] ?? $levelTone[3] }}">{{ __('cse::ui.guide.priority.'.$topic['level']) }}</span>
                            </div>
                            @if (! empty($topic['cover']))<p class="mt-1 text-sm text-ink-muted"><span class="font-semibold text-ink">{{ __('cse::ui.guide.planner.cover') }}:</span> {{ $topic['cover'] }}</p>@endif
                            @if ($topic['links'])
                                <div class="mt-2 flex flex-wrap gap-2">
                                    @foreach ($topic['links'] as $link)
                                        <a href="{{ $link['url'] }}" class="inline-flex min-h-9 items-center rounded-lg border border-line px-3 text-xs font-semibold text-accent hover:bg-surface-muted">{{ $link['label'] }}</a>
                                    @endforeach
                                </div>
                            @endif
                            @if (! empty($topic['questions']))
                                <details class="mt-3 border-t border-line pt-2 text-sm">
                                    <summary class="flex min-h-9 cursor-pointer items-center font-semibold text-ink-muted hover:text-ink">{{ __('cse::ui.guide.planner.questions', ['count' => count($topic['questions'])]) }}</summary>
                                    <ul class="mt-2 space-y-2">
                                        @foreach ($topic['questions'] as $question)
                                            <li class="flex gap-2 text-ink-muted"><span class="mt-0.5 h-fit shrink-0 rounded bg-surface-muted px-1.5 text-xs font-semibold">{{ __('cse::ui.guide.question_types.'.$question['type']) }}</span><span>{{ $question['q'] }}</span></li>
                                        @endforeach
                                    </ul>
                                </details>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</x-cse::layout>
