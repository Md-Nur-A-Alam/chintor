@php($field = 'h-10 rounded-xl border border-line bg-surface px-2 text-sm text-ink')
<x-cse::layout :title="__('cse::ui.archive.title')">
    <h1 class="text-2xl font-bold text-ink sm:text-3xl">{{ __('cse::ui.archive.title') }}</h1>
    <p class="mt-2 max-w-3xl text-ink-muted">{{ __('cse::ui.archive.subtitle') }}</p>

    <form method="GET" action="{{ route('cse.archive') }}" class="mt-4 flex flex-wrap items-center gap-3">
        <label class="flex items-center gap-2 text-sm text-ink-muted">{{ __('cse::ui.archive.year') }}
            <select name="year" class="{{ $field }}">
                <option value="">{{ __('cse::ui.bank.all') }}</option>
                @foreach ($years as $option)<option value="{{ $option }}" @selected($year === $option)>{{ $option === 'Undated' ? __('cse::ui.archive.undated') : $option }}</option>@endforeach
            </select>
        </label>
        <label class="flex items-center gap-2 text-sm text-ink-muted">{{ __('cse::ui.archive.subject') }}
            <select name="topic" class="{{ $field }}">
                <option value="">{{ __('cse::ui.bank.all') }}</option>
                @foreach ($topics as $option)<option value="{{ $option->slug }}" @selected($topicSlug === $option->slug)>{{ $option->displayName() }}</option>@endforeach
            </select>
        </label>
        <button type="submit" class="inline-flex h-10 items-center rounded-xl bg-brand px-4 text-sm font-semibold text-brand-ink hover:opacity-90">{{ __('cse::ui.bank.filter') }}</button>
        <a href="{{ route('cse.archive') }}" class="inline-flex h-10 items-center rounded-xl px-3 text-sm font-semibold text-ink-muted hover:bg-surface-muted">{{ __('cse::ui.bank.reset') }}</a>
        <span class="ms-auto text-sm font-semibold text-ink-muted">{{ __('cse::ui.bank.questions', ['count' => number_format($questions->total())]) }}</span>
    </form>

    <div class="mt-5 columns-1 gap-4 md:columns-3 xl:columns-4 [&>*]:mb-4 [&>*]:break-inside-avoid">
        @forelse ($questions as $question)
            <x-cse::question-card :question="$question" :number="$questions->firstItem() + $loop->index" />
        @empty
            <p class="text-ink-muted">{{ __('cse::ui.bank.empty') }}</p>
        @endforelse
    </div>

    <x-cse::pager :paginator="$questions" />
</x-cse::layout>
