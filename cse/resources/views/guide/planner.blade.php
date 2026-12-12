<x-cse::layout :title="__('cse::ui.guide.planner.title')">
    <h1 class="text-2xl font-bold text-ink sm:text-3xl">{{ $planner['title'] ?? __('cse::ui.guide.planner.title') }}</h1>
    <p class="mt-2 max-w-3xl text-ink-muted">{{ __('cse::ui.guide.planner.subtitle', ['from' => \Illuminate\Support\Carbon::parse($planner['start'])->translatedFormat('j M Y'), 'to' => \Illuminate\Support\Carbon::parse($planner['end'])->translatedFormat('j M Y')]) }}</p>
    @if (! empty($planner['note']))<p class="mt-2 max-w-3xl text-sm text-ink-subtle">{{ $planner['note'] }}</p>@endif

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($planner['subjects'] as $subject)
            @php($current = $subject['start'] <= $today && $today <= $subject['end'])
            <a href="{{ route('cse.planner.show', $subject['id']) }}" class="flex flex-col rounded-card border bg-surface p-5 shadow-card transition-colors hover:border-line-strong {{ $current ? 'border-accent' : 'border-line' }}">
                <div class="flex items-start justify-between gap-2">
                    <span class="text-xs font-semibold text-ink-subtle">{{ $loop->iteration }}</span>
                    @if ($current)<span class="rounded-full bg-accent-soft px-2 py-0.5 text-xs font-semibold text-accent-ink">{{ __('cse::ui.guide.planner.today') }}</span>@endif
                </div>
                <h2 class="mt-1 font-bold text-ink">{{ $subject['title'] }}</h2>
                <p class="mt-2 text-sm text-ink-muted">{{ \Illuminate\Support\Carbon::parse($subject['start'])->translatedFormat('j M') }} – {{ \Illuminate\Support\Carbon::parse($subject['end'])->translatedFormat('j M') }} · {{ __('cse::ui.guide.planner.days', ['count' => $subject['days']]) }}</p>
                <p class="text-xs text-ink-subtle">{{ __('cse::ui.guide.planner.topics', ['count' => count($subject['topics'])]) }}</p>
            </a>
        @endforeach
    </div>
</x-cse::layout>
