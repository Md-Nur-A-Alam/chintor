<x-cse::layout :title="__('cse::ui.guide.prep.masters.title')">
    <h1 class="text-2xl font-bold text-ink sm:text-3xl">{{ $prep['title'] ?? __('cse::ui.guide.prep.masters.title') }}</h1>
    @if (! empty($prep['howToUse']))<p class="mt-2 max-w-3xl text-ink-muted"><span class="font-semibold text-ink">{{ __('cse::ui.guide.prep.how_to_use') }}:</span> {{ $prep['howToUse'] }}</p>@endif

    @if (! empty($prep['examFormats']))
        <x-cse::card :title="__('cse::ui.guide.prep.formats')" class="mt-6">
            <dl class="grid gap-4 md:grid-cols-2">
                @foreach ($prep['examFormats'] as $format)
                    <div class="rounded-xl border border-line p-3 text-sm">
                        <dt class="font-bold text-ink">{{ $format['university'] }}</dt>
                        <dd class="mt-1 text-ink-muted">{{ $format['format'] ?? '' }}</dd>
                        @if (! empty($format['focus']))<dd class="mt-1 text-ink-muted"><span class="font-semibold text-ink">{{ __('cse::ui.guide.prep.focus') }}:</span> {{ $format['focus'] }}</dd>@endif
                    </div>
                @endforeach
            </dl>
        </x-cse::card>
    @endif

    @if (! empty($prep['studyPlan']))
        <x-cse::card :title="__('cse::ui.guide.prep.plan')" class="mt-6">
            @if (! empty($prep['studyPlan']['note']))<p class="mb-3 text-sm text-ink-muted">{{ $prep['studyPlan']['note'] }}</p>@endif
            <ol class="space-y-3">
                @foreach ($prep['studyPlan']['weeks'] ?? [] as $week)
                    <li class="rounded-xl border border-line p-3 text-sm">
                        <p class="font-bold text-ink">{{ __('cse::ui.guide.prep.week', ['number' => $week['week']]) }} <span class="font-normal text-ink-subtle">· {{ \Illuminate\Support\Carbon::parse($week['from'])->translatedFormat('j M') }}</span></p>
                        <p class="text-ink-muted">{{ $week['focus'] }}</p>
                        <ul class="mt-1 list-disc space-y-0.5 ps-5 text-ink-muted">@foreach ($week['tasks'] ?? [] as $task)<li>{{ $task }}</li>@endforeach</ul>
                    </li>
                @endforeach
            </ol>
        </x-cse::card>
    @endif

    @include('cse::guide._segments', ['segments' => $prep['segments'] ?? []])

    @if (! empty($prep['resources']))
        <x-cse::card :title="__('cse::ui.guide.prep.resources')" class="mt-8">
            <dl class="grid gap-4 md:grid-cols-2">
                @foreach ($prep['resources'] as $resource)
                    <div class="text-sm"><dt class="font-bold text-ink">{{ $resource['subject'] }}</dt><dd><ul class="mt-1 list-disc space-y-0.5 ps-5 text-ink-muted">@foreach ($resource['items'] as $item)<li>{{ $item }}</li>@endforeach</ul></dd></div>
                @endforeach
            </dl>
        </x-cse::card>
    @endif
</x-cse::layout>
