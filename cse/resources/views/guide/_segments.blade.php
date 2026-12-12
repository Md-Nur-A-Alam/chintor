@foreach ($segments as $segment)
    <section class="mt-8">
        <h2 class="text-xl font-bold text-ink">{{ app()->getLocale() === 'bn' && ! empty($segment['nameBn']) ? $segment['nameBn'] : $segment['name'] }}</h2>
        <div class="mt-3 space-y-3">
            @foreach ($segment['subjects'] ?? [] as $subject)
                <details class="rounded-card border border-line bg-surface p-4 shadow-card">
                    <summary class="flex min-h-9 cursor-pointer flex-wrap items-center gap-2 font-bold text-ink">
                        {{ $subject['name'] }}
                        @if (! empty($subject['priority']))<span class="rounded-full bg-surface-muted px-2 py-0.5 text-xs font-semibold text-ink-muted">{{ __('cse::ui.guide.prep.priority') }}: {{ __('cse::ui.guide.prep.priorities.'.$subject['priority']) }}</span>@endif
                    </summary>
                    <div class="mt-3 space-y-4">
                        @foreach ($subject['topics'] ?? [] as $topic)
                            <div>
                                <h3 class="font-semibold text-ink">{{ $topic['name'] }}</h3>
                                @if (! empty($topic['atoms']))<ul class="mt-1 list-disc space-y-0.5 ps-5 text-sm text-ink-muted">@foreach ($topic['atoms'] as $atom)<li>{{ $atom }}</li>@endforeach</ul>@endif
                                @if (! empty($topic['questions']))
                                    <p class="mb-1 mt-2 text-xs font-semibold text-ink-subtle">{{ __('cse::ui.guide.prep.questions') }}</p>
                                    <ul class="space-y-1.5 text-sm text-ink-muted">@foreach ($topic['questions'] as $question)<li class="flex gap-2"><span class="mt-0.5 h-fit shrink-0 rounded bg-surface-muted px-1.5 text-xs font-semibold">{{ $question['type'] }}</span><span>{{ $question['q'] }}</span></li>@endforeach</ul>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </details>
            @endforeach
        </div>
    </section>
@endforeach
