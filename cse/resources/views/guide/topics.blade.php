<x-cse::layout :title="__('cse::ui.guide.topics.title')">
    <h1 class="text-2xl font-bold text-ink sm:text-3xl">{{ __('cse::ui.guide.topics.title') }}</h1>
    <p class="mt-2 max-w-3xl text-ink-muted">{{ __('cse::ui.guide.topics.subtitle') }}</p>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($list['subjects'] as $subject)
            <a href="{{ route('cse.topics.show', $subject['id']) }}" class="flex flex-col rounded-card border border-line bg-surface p-5 shadow-card transition-colors hover:border-line-strong">
                <h2 class="font-bold text-ink">{{ app()->getLocale() === 'bn' && ! empty($subject['nameBn']) ? $subject['nameBn'] : $subject['name'] }}</h2>
                @if (! empty($subject['why']))<p class="mt-2 line-clamp-3 text-sm text-ink-muted">{{ $subject['why'] }}</p>@endif
                <p class="mt-3 flex items-center justify-between text-xs text-ink-subtle">
                    <span>{{ __('cse::ui.guide.topics.count', ['count' => count($subject['topics'])]) }}</span>
                    <span x-data x-text="@js(__('cse::ui.guide.topics.done', ['done' => ':d', 'total' => count($subject['topics'])])).replace(':d', Object.keys($store.done.items).filter((key) => key.startsWith(@js($subject['id'].'/'))).length)"></span>
                </p>
            </a>
        @endforeach
    </div>
</x-cse::layout>
