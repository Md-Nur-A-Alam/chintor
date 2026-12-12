<x-cse::layout :title="__('cse::ui.panel.tabs.jobs')">
    @include('cse::panel._tabs')

    <div class="grid items-start gap-6 xl:grid-cols-[32rem_minmax(0,1fr)]">
        <form method="POST" action="{{ route('cse.panel.jobs.store') }}" class="rounded-card border border-line bg-surface p-5 shadow-card">
            @csrf
            <h2 class="mb-1 text-lg font-bold text-ink">{{ __('cse::ui.panel.jobs.add') }}</h2>
            <p class="mb-4 text-sm text-ink-muted">{{ __('cse::ui.panel.jobs.add_hint') }}</p>
            @include('cse::panel._job-form')
            <button type="submit" class="mt-4 inline-flex min-h-11 cursor-pointer items-center rounded-xl bg-accent px-5 font-semibold text-on-accent hover:bg-accent-hover">{{ __('cse::ui.panel.jobs.add') }}</button>
        </form>

        <section class="rounded-card border border-line bg-surface shadow-card">
            <h2 class="border-b border-line px-5 py-4 text-lg font-bold text-ink">{{ __('cse::ui.panel.jobs.list') }} <span class="text-sm font-normal text-ink-subtle">({{ $jobs->count() }})</span></h2>
            <ul class="divide-y divide-line">
                @forelse ($jobs as $item)
                    <li class="flex flex-wrap items-center gap-3 px-5 py-3 {{ $item->isOpen() ? '' : 'opacity-70' }}">
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold text-accent-ink">{{ $item->university }}{{ $item->department ? ' · '.$item->department : '' }}</p>
                            <p class="truncate font-semibold text-ink">{{ $item->title }}</p>
                            <p class="text-xs text-ink-subtle">{{ $item->deadline ? $item->deadline->translatedFormat('j M Y') : __('cse::ui.common.no_deadline') }}{{ $item->source ? ' · '.$item->source : '' }}</p>
                        </div>
                        <x-cse::countdown :days="$item->daysLeft()" />
                        <a href="{{ route('cse.panel.jobs.edit', $item) }}" class="inline-flex min-h-9 items-center rounded-lg px-3 text-sm font-semibold text-ink-muted hover:bg-surface-muted">{{ __('cse::ui.panel.edit') }}</a>
                    </li>
                @empty
                    <li class="px-5 py-6 text-sm text-ink-muted">{{ __('cse::ui.panel.jobs.empty') }}</li>
                @endforelse
            </ul>
        </section>
    </div>
    @include('cse::panel._universities-list')
</x-cse::layout>
