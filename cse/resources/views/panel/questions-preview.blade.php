{{-- The check before saving: what will be added, skipped as a duplicate, or rejected and why. --}}
@php
    $good = collect($rows)->filter(fn (array $row): bool => $row['errors'] === [] && ! $row['duplicate'])->count();
    $duplicates = collect($rows)->where('duplicate', true)->count();
    $bad = collect($rows)->filter(fn (array $row): bool => $row['errors'] !== [])->count();
@endphp
<x-cse::layout :title="__('cse::ui.panel.import.preview')">
    @include('cse::panel._tabs')

    <div class="flex flex-wrap items-center gap-3">
        <h2 class="me-auto text-xl font-bold text-ink">{{ __('cse::ui.panel.import.preview') }}</h2>
        <span class="rounded-full bg-emerald-500/15 px-3 py-1 text-sm font-semibold text-emerald-700 dark:text-emerald-300">{{ __('cse::ui.panel.import.will_add', ['count' => $good]) }}</span>
        <span class="rounded-full bg-surface-muted px-3 py-1 text-sm font-semibold text-ink-muted">{{ __('cse::ui.panel.import.duplicates', ['count' => $duplicates]) }}</span>
        <span class="rounded-full bg-rose-500/15 px-3 py-1 text-sm font-semibold text-rose-700 dark:text-rose-300">{{ __('cse::ui.panel.import.rejected', ['count' => $bad]) }}</span>
    </div>

    @if ($newTopics !== [])
        <p class="mt-4 rounded-xl bg-accent-soft px-4 py-3 text-sm text-accent-ink">{{ __('cse::ui.panel.import.new_topics', ['topics' => collect($newTopics)->pluck('name')->implode(', ')]) }}</p>
    @endif

    <form method="POST" action="{{ route('cse.panel.questions.import') }}" class="mt-4 flex flex-wrap gap-2">
        @csrf
        <input type="hidden" name="json" value="{{ $json }}">
        @if ($createTopics)<input type="hidden" name="create_topics" value="1">@endif
        <button type="submit" @disabled($good === 0) class="inline-flex min-h-11 cursor-pointer items-center rounded-xl bg-accent px-5 font-semibold text-on-accent hover:bg-accent-hover disabled:cursor-not-allowed disabled:opacity-50">{{ __('cse::ui.panel.import.save', ['count' => $good]) }}</button>
        <a href="{{ route('cse.panel.questions') }}" class="inline-flex min-h-11 items-center rounded-xl border border-line px-5 font-semibold text-ink hover:bg-surface-muted">{{ __('cse::ui.panel.cancel') }}</a>
    </form>

    <div class="mt-5 columns-1 gap-4 md:columns-2 xl:columns-3 2xl:columns-4 [&>*]:mb-4 [&>*]:break-inside-avoid">
        @foreach ($rows as $row)
            @php($state = $row['errors'] !== [] ? 'bad' : ($row['duplicate'] ? 'duplicate' : 'good'))
            <article @class(['rounded-card border bg-surface p-4 text-sm shadow-card', 'border-emerald-500/40' => $state === 'good', 'border-line opacity-70' => $state === 'duplicate', 'border-rose-500/50' => $state === 'bad'])>
                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                    <span class="grid h-6 min-w-6 place-items-center rounded-md bg-brand px-1.5 font-bold text-brand-ink">{{ $row['number'] }}</span>
                    <span class="rounded-full bg-brand-soft px-2 py-0.5 font-semibold text-brand dark:text-teal-200">{{ $topics->get($row['data']['topic_slug'])?->name ?? $row['data']['topic_slug'] }}</span>
                    <span class="rounded-full bg-surface-muted px-2 py-0.5 font-semibold text-ink-muted">{{ __('cse::ui.bank.kinds.'.(in_array($row['data']['kind'], \Cse\Models\Question::KINDS, true) ? $row['data']['kind'] : 'curated')) }}</span>
                    @if ($row['data']['year'] || $row['data']['exam'])<span class="truncate text-ink-subtle">{{ collect([$row['data']['year'], $row['data']['exam']])->filter()->implode(' · ') }}</span>@endif
                    <span class="ms-auto font-semibold {{ $state === 'good' ? 'text-emerald-600 dark:text-emerald-400' : ($state === 'bad' ? 'text-rose-600 dark:text-rose-400' : 'text-ink-subtle') }}">{{ __("cse::ui.panel.import.states.$state") }}</span>
                </div>
                <p class="mt-2 font-semibold text-ink">{{ $row['data']['question'] ?: '—' }}</p>
                <ol class="mt-2 space-y-1">
                    @foreach ($row['data']['options'] as $index => $option)
                        <li @class(['rounded-lg px-2 py-1', 'bg-emerald-500/10 font-semibold text-ink' => $row['errors'] === [] && $index === $row['data']['answer'], 'text-ink-muted' => ! ($row['errors'] === [] && $index === $row['data']['answer'])])>{{ chr(65 + $index) }}. {{ $option }}</li>
                    @endforeach
                </ol>
                @if ($row['errors'] !== [])
                    <ul class="mt-2 list-disc space-y-0.5 ps-5 text-rose-700 dark:text-rose-300">@foreach ($row['errors'] as $error)<li>{{ $error }}</li>@endforeach</ul>
                @endif
            </article>
        @endforeach
    </div>
</x-cse::layout>
