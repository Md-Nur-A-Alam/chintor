<x-cse::layout :title="__('cse::ui.guide.prep.lecturer.title')">
    <h1 class="text-2xl font-bold text-ink sm:text-3xl">{{ $prep['title'] ?? __('cse::ui.guide.prep.lecturer.title') }}</h1>
    @if (! empty($prep['howToUse']))<p class="mt-2 max-w-3xl text-ink-muted"><span class="font-semibold text-ink">{{ __('cse::ui.guide.prep.how_to_use') }}:</span> {{ $prep['howToUse'] }}</p>@endif
    @include('cse::guide._segments', ['segments' => $prep['segments'] ?? []])
</x-cse::layout>
