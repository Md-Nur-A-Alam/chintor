<x-cse::layout :title="$topic->displayName()">
    <a href="{{ route('cse.bank') }}" class="text-sm font-semibold text-ink-muted hover:underline">← {{ __('cse::ui.bank.title') }}</a>
    <h1 class="mt-2 text-2xl font-bold text-ink sm:text-3xl">{{ $topic->displayName() }}</h1>
    @if ($topic->summary)<p class="mt-2 max-w-3xl text-ink-muted">{{ $topic->summary }}</p>@endif

    <div x-data="cseReading" class="mt-5 grid gap-6 xl:grid-cols-3">
        @include('cse::components.partials.reading-progress')
        <div class="xl:col-span-2">
            <x-cse::card :title="__('cse::ui.bank.lecture')">
                @if ($topic->lecture)
                    <div class="cse-prose" x-ref="article">{!! $topic->lectureHtml() !!}</div>
                @else
                    <p class="text-ink-muted">{{ __('cse::ui.bank.no_lecture') }}</p>
                @endif
            </x-cse::card>
        </div>

        <aside class="space-y-4 xl:sticky xl:top-20 xl:self-start">
            <x-cse::card :title="__('cse::ui.bank.practice')">
                <a href="{{ route('cse.bank.practice', $topic) }}" class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-accent px-5 font-semibold text-on-accent shadow-glow hover:bg-accent-hover">{{ __('cse::ui.bank.practice') }} · {{ __('cse::ui.bank.questions', ['count' => number_format(array_sum($kinds))]) }}</a>

                <p class="mb-1 mt-4 text-xs font-semibold text-ink-subtle">{{ __('cse::ui.bank.level') }}</p>
                <ul class="space-y-1 text-sm">
                    @foreach ([1, 2, 3] as $level)
                        @if (! empty($levels[$level]))
                            <li><a href="{{ route('cse.bank.practice', [$topic, 'level' => $level]) }}" class="flex min-h-10 items-center justify-between rounded-lg px-2 text-ink-muted hover:bg-surface-muted hover:text-ink"><span>{{ __("cse::ui.bank.levels.$level") }}</span><span class="font-semibold">{{ number_format($levels[$level]) }}</span></a></li>
                        @endif
                    @endforeach
                </ul>

                <p class="mb-1 mt-4 text-xs font-semibold text-ink-subtle">{{ __('cse::ui.bank.kind') }}</p>
                <ul class="space-y-1 text-sm">
                    @foreach ($kinds as $kind => $total)
                        <li><a href="{{ route('cse.bank.practice', [$topic, 'kind' => $kind]) }}" class="flex min-h-10 items-center justify-between rounded-lg px-2 text-ink-muted hover:bg-surface-muted hover:text-ink"><span>{{ __("cse::ui.bank.kinds.$kind") }}</span><span class="font-semibold">{{ number_format($total) }}</span></a></li>
                    @endforeach
                </ul>
                @if (! empty($kinds['generated']))<p class="mt-3 text-xs text-ink-subtle">{{ __('cse::ui.bank.drills_note') }}</p>@endif
            </x-cse::card>
            <div class="hidden max-h-[calc(100dvh-30rem)] overflow-y-auto xl:block">
                @include('cse::components.partials.reading-toc')
            </div>
        </aside>
    </div>
</x-cse::layout>
