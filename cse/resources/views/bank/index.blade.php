<x-cse::layout :title="__('cse::ui.bank.title')">
    <h1 class="text-2xl font-bold text-ink sm:text-3xl">{{ __('cse::ui.bank.title') }}</h1>
    <p class="mt-2 max-w-3xl text-ink-muted">{{ __('cse::ui.bank.subtitle', ['count' => number_format($total), 'topics' => $topics->count()]) }}</p>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($topics as $topic)
            @php($kinds = $counts[$topic->slug] ?? [])
            <a href="{{ route('cse.bank.topic', $topic) }}" class="group flex flex-col rounded-card border border-line bg-surface p-5 shadow-card transition-colors hover:border-line-strong">
                <div class="flex items-start justify-between gap-3">
                    <h2 class="font-bold leading-snug text-ink group-hover:underline">{{ $topic->displayName() }}</h2>
                    <span class="shrink-0 rounded-full bg-brand-soft px-2 py-0.5 text-xs font-semibold text-brand dark:text-teal-200">{{ __('cse::ui.bank.questions', ['count' => number_format(array_sum($kinds))]) }}</span>
                </div>
                @if ($topic->summary)<p class="mt-2 text-sm text-ink-muted">{{ $topic->summary }}</p>@endif
                <p class="mt-3 text-xs text-ink-subtle">{{ __('cse::ui.bank.weight') }}: {{ str_repeat('●', $topic->weight) }}{{ str_repeat('○', 3 - $topic->weight) }}</p>
            </a>
        @endforeach
    </div>
</x-cse::layout>
