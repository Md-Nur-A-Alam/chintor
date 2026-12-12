<x-cse::layout :title="$lesson->title">
    <a href="{{ route('cse.learn') }}" class="text-sm font-semibold text-ink-muted hover:underline">← {{ __('cse::ui.learn.title') }}</a>
    <h1 class="mt-2 text-2xl font-bold text-ink sm:text-3xl">{{ $lesson->title }}</h1>

    <div x-data="{ tab: 'lecture' }" class="mt-5">
        <div class="flex gap-2 border-b border-line" role="tablist">
            @foreach (['lecture', 'slides', 'practice'] as $tab)
                <button type="button" role="tab" x-on:click="tab = '{{ $tab }}'" x-bind:aria-selected="tab === '{{ $tab }}'"
                        class="-mb-px min-h-11 border-b-2 px-4 text-sm font-semibold"
                        x-bind:class="tab === '{{ $tab }}' ? 'border-accent text-ink' : 'border-transparent text-ink-muted hover:text-ink'">{{ __("cse::ui.learn.tabs.$tab") }}</button>
            @endforeach
        </div>

        <div x-show="tab === 'lecture'" role="tabpanel" class="mt-5">
            <x-cse::card>
                @if ($lesson->lecture)
                    <div class="cse-prose">{!! $lesson->lectureHtml() !!}</div>
                @else
                    <p class="text-ink-muted">{{ __('cse::ui.bank.no_lecture') }}</p>
                @endif
            </x-cse::card>
        </div>

        <div x-show="tab === 'slides'" x-cloak role="tabpanel" class="mt-5 space-y-4">
            @forelse ($slides as $slide)
                <x-cse::card>
                    <p class="mb-2 text-xs font-semibold text-ink-subtle">{{ __('cse::ui.learn.slide', ['number' => $loop->iteration, 'count' => $loop->count]) }}</p>
                    <div class="cse-prose">{!! $slide['html'] !!}</div>
                    @if ($slide['note'])
                        <details class="mt-3 rounded-xl bg-surface-muted p-3 text-sm text-ink-muted">
                            <summary class="cursor-pointer font-semibold text-ink">{{ __('cse::ui.learn.teacher_note') }}</summary>
                            <p class="mt-2">{!! $slide['note'] !!}</p>
                        </details>
                    @endif
                </x-cse::card>
            @empty
                <p class="text-ink-muted">{{ __('cse::ui.learn.no_slides') }}</p>
            @endforelse
        </div>

        <div x-show="tab === 'practice'" x-cloak role="tabpanel" class="mt-5 space-y-8">
            @forelse ($questions as $type => $group)
                <section>
                    <h2 class="mb-3 text-lg font-bold text-ink">{{ __("cse::ui.learn.types.$type") }} <span class="text-sm font-normal text-ink-subtle">({{ $group->count() }})</span></h2>
                    <div class="columns-1 gap-4 md:columns-3 xl:columns-4 [&>*]:mb-4 [&>*]:break-inside-avoid">
                        @foreach ($group as $question)
                            <x-cse::lesson-question :question="$question" :number="$loop->iteration" />
                        @endforeach
                    </div>
                </section>
            @empty
                <p class="text-ink-muted">{{ __('cse::ui.learn.no_questions') }}</p>
            @endforelse
        </div>
    </div>

    <nav class="mt-8 flex items-center justify-between gap-3">
        @if ($previous)<a href="{{ route('cse.learn.show', [$lesson->subject, $previous->slug]) }}" class="inline-flex min-h-11 items-center rounded-xl border border-line px-4 text-sm font-semibold text-ink hover:bg-surface-muted">← {{ $previous->title }}</a>@else<span></span>@endif
        @if ($next)<a href="{{ route('cse.learn.show', [$lesson->subject, $next->slug]) }}" class="inline-flex min-h-11 items-center rounded-xl bg-brand px-4 text-sm font-semibold text-brand-ink hover:opacity-90">{{ $next->title }} →</a>@endif
    </nav>
</x-cse::layout>
