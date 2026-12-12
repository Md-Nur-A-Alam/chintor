@php
    $tone = [1 => 'bg-accent-soft text-accent-ink', 2 => 'bg-surface-muted text-ink-muted', 3 => 'bg-surface-muted text-ink-subtle'];
@endphp
<x-cse::layout :title="$subject['name']">
    <a href="{{ route('cse.topics') }}" class="text-sm font-semibold text-ink-muted hover:underline">← {{ __('cse::ui.guide.topics.back') }}</a>
    <h1 id="{{ $subject['id'] }}" class="mt-2 text-2xl font-bold text-ink sm:text-3xl">{{ app()->getLocale() === 'bn' && ! empty($subject['nameBn']) ? $subject['nameBn'] : $subject['name'] }}</h1>
    @if (! empty($subject['why']))<p class="mt-2 max-w-3xl text-ink-muted"><span class="font-semibold text-ink">{{ __('cse::ui.guide.topics.why') }}:</span> {{ $subject['why'] }}</p>@endif

    <div class="mt-6 space-y-3">
        @foreach ($subject['topics'] as $topic)
            @php($key = $subject['id'].'/'.$topic['t'])
            <article class="rounded-card border border-line bg-surface p-4 shadow-card" x-data="{ key: @js($key) }">
                <div class="flex flex-wrap items-start gap-3">
                    <label class="flex min-h-9 flex-1 cursor-pointer items-start gap-3">
                        <input type="checkbox" class="mt-1 size-5 accent-teal-600" x-bind:checked="$store.done.has(key)" x-on:change="$store.done.toggle(key)">
                        <span class="font-bold text-ink">{{ $topic['t'] }}</span>
                    </label>
                    <div class="flex flex-wrap gap-1.5 text-xs">
                        <span class="rounded-full px-2 py-0.5 font-semibold {{ $tone[$topic['p']] ?? $tone[3] }}">{{ __('cse::ui.guide.priority.'.$topic['p']) }}</span>
                        @foreach ($topic['k'] ?? [] as $kind)<span class="rounded-full bg-surface-muted px-2 py-0.5 font-semibold text-ink-muted">{{ __('cse::ui.guide.kinds.'.$kind) }}</span>@endforeach
                    </div>
                </div>
                @if (! empty($topic['a']))
                    <ul class="mt-2 list-disc space-y-0.5 ps-12 text-sm text-ink-muted">@foreach ($topic['a'] as $point)<li>{{ $point }}</li>@endforeach</ul>
                @endif
            </article>
        @endforeach
    </div>
</x-cse::layout>
