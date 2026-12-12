<x-cse::layout :title="__('cse::ui.learn.title')">
    <h1 class="text-2xl font-bold text-ink sm:text-3xl">{{ __('cse::ui.learn.title') }}</h1>
    <p class="mt-2 max-w-3xl text-ink-muted">{{ __('cse::ui.learn.subtitle') }}</p>

    @foreach ($subjects as $subject => $lessons)
        <section class="mt-8">
            <h2 class="text-xl font-bold text-ink">{{ __('cse::ui.learn.subjects.'.$subject) !== 'cse::ui.learn.subjects.'.$subject ? __('cse::ui.learn.subjects.'.$subject) : ucfirst($subject) }}
                <span class="ms-2 text-sm font-normal text-ink-subtle">{{ __('cse::ui.learn.lessons', ['count' => $lessons->count()]) }}</span></h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($lessons as $lesson)
                    <a href="{{ route('cse.learn.show', [$subject, $lesson->slug]) }}" class="flex flex-col rounded-card border border-line bg-surface p-4 shadow-card transition-colors hover:border-line-strong">
                        <span class="text-xs font-semibold text-ink-subtle">{{ $loop->iteration }}</span>
                        <span class="mt-1 font-bold leading-snug text-ink">{{ $lesson->title }}</span>
                        <span class="mt-2 text-xs text-ink-subtle">{{ __('cse::ui.learn.questions', ['count' => $lesson->questions_count]) }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endforeach
</x-cse::layout>
