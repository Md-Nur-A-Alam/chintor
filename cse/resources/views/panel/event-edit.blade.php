<x-cse::layout :title="__('cse::ui.panel.events.edit')">
    @include('cse::panel._tabs')

    <form method="POST" action="{{ route('cse.panel.events.update', $event) }}" class="max-w-2xl rounded-card border border-line bg-surface p-5 shadow-card">
        @csrf
        @method('PUT')
        <h2 class="mb-4 text-lg font-bold text-ink">{{ __('cse::ui.panel.events.edit') }}</h2>
        @include('cse::panel._event-form')
        <div class="mt-4 flex flex-wrap gap-2">
            <button type="submit" class="inline-flex min-h-11 cursor-pointer items-center rounded-xl bg-accent px-5 font-semibold text-on-accent hover:bg-accent-hover">{{ __('cse::ui.today.save') }}</button>
            <a href="{{ route('cse.panel.events') }}" class="inline-flex min-h-11 items-center rounded-xl border border-line px-5 font-semibold text-ink hover:bg-surface-muted">{{ __('cse::ui.panel.cancel') }}</a>
        </div>
    </form>
    <form method="POST" action="{{ route('cse.panel.events.destroy', $event) }}" class="mt-3" x-data x-on:submit="if (! confirm(@js(__('cse::ui.panel.confirm_delete')))) $event.preventDefault()">
        @csrf
        @method('DELETE')
        <button type="submit" class="inline-flex min-h-10 cursor-pointer items-center rounded-xl px-4 text-sm font-semibold text-rose-600 hover:bg-rose-500/10">{{ __('cse::ui.panel.delete') }}</button>
    </form>
    @include('cse::panel._universities-list')
</x-cse::layout>
