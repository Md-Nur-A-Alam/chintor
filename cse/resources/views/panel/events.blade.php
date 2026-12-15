<x-cse::layout :title="__('cse::ui.panel.tabs.events')">
    @include('cse::panel._tabs')

    <div class="grid items-start gap-6 xl:grid-cols-[28rem_minmax(0,1fr)]">
        <form method="POST" action="{{ route('cse.panel.events.store') }}" class="rounded-card border border-line bg-surface p-5 shadow-card xl:sticky xl:top-20">
            @csrf
            <h2 class="mb-4 text-lg font-bold text-ink">{{ __('cse::ui.panel.events.add') }}</h2>
            @include('cse::panel._event-form')
            <button type="submit" class="mt-4 inline-flex min-h-11 cursor-pointer items-center rounded-xl bg-accent px-5 font-semibold text-on-accent hover:bg-accent-hover">{{ __('cse::ui.panel.events.add') }}</button>
        </form>

        <div class="space-y-6">
            @foreach (['upcoming' => $upcoming, 'past' => $past] as $group => $events)
                <section class="rounded-card border border-line bg-surface shadow-card">
                    <h2 class="border-b border-line px-5 py-4 text-lg font-bold text-ink">{{ __("cse::ui.panel.events.$group") }} <span class="text-sm font-normal text-ink-subtle">({{ $events->count() }})</span></h2>
                    <ul class="divide-y divide-line">
                        @forelse ($events as $item)
                            <li class="flex flex-wrap items-center gap-3 px-5 py-3 {{ $group === 'past' ? 'opacity-70' : '' }}">
                                <div class="w-12 shrink-0 text-center leading-tight">
                                    <div class="text-[11px] font-semibold uppercase text-ink-subtle">{{ $item->date->translatedFormat('M') }}</div>
                                    <div class="text-lg font-bold tabular-nums text-ink">{{ $item->date->day }}</div>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-semibold text-accent-ink">{{ __("cse::ui.panel.events.kinds.{$item->kind}") }}{{ $item->time ? ' · '.$item->time : '' }}{{ $item->university ? ' · '.$item->university : '' }}</p>
                                    @if ($item->url)
                                        <a href="{{ $item->url }}" target="_blank" rel="noopener" class="block truncate font-semibold text-ink hover:underline">{{ $item->title }}</a>
                                    @else
                                        <p class="truncate font-semibold text-ink">{{ $item->title }}</p>
                                    @endif
                                    @if ($item->notes)<p class="truncate text-xs text-ink-subtle">{{ $item->notes }}</p>@endif
                                </div>
                                @if ($group === 'upcoming')<x-cse::countdown :days="$item->daysLeft()" />@endif
                                <a href="{{ route('cse.panel.events.edit', $item) }}" class="inline-flex min-h-9 items-center rounded-lg px-3 text-sm font-semibold text-ink-muted hover:bg-surface-muted">{{ __('cse::ui.panel.edit') }}</a>
                            </li>
                        @empty
                            <li class="px-5 py-6 text-sm text-ink-muted">{{ __('cse::ui.panel.events.empty') }}</li>
                        @endforelse
                    </ul>
                </section>
            @endforeach
        </div>
    </div>
    @include('cse::panel._universities-list')
</x-cse::layout>
