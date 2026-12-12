@php
    $field = 'h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm text-ink focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus/30';
    $label = 'mb-1 block text-xs font-semibold text-ink-muted';
@endphp
<x-cse::layout :title="__('cse::ui.panel.tabs.materials')">
    @include('cse::panel._tabs')

    <div class="grid items-start gap-6 xl:grid-cols-[26rem_minmax(0,1fr)]">
        <form method="POST" action="{{ route('cse.panel.materials.store') }}" enctype="multipart/form-data" class="rounded-card border border-line bg-surface p-5 shadow-card xl:sticky xl:top-20"
              x-data="{ mode: @js($folders->isEmpty() || old('folder_new') ? 'new' : 'existing'), names: [], get newFolder() { return this.mode === 'new' } }">
            @csrf
            <h2 class="text-lg font-bold text-ink">{{ __('cse::ui.panel.materials.upload') }}</h2>
            <p class="mt-1 text-sm text-ink-muted">{{ __('cse::ui.panel.materials.upload_hint') }}</p>

            <label class="mt-4 flex min-h-32 cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-line-strong p-4 text-center text-sm text-ink-muted hover:bg-surface-muted">
                <svg class="size-8 text-accent" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V4m0 0L8 8m4-4l4 4M5 20h14"/></svg>
                <span class="mt-2 font-semibold text-ink">{{ __('cse::ui.panel.materials.choose') }}</span>
                <span class="text-xs" x-text="names.length ? names.join(', ') : @js(__('cse::ui.panel.materials.limit'))"></span>
                <input type="file" name="files[]" accept="application/pdf" multiple required class="sr-only" x-on:change="names = [...$event.target.files].map((file) => file.name)">
            </label>

            <div class="mt-4">
                <span class="{{ $label }}">{{ __('cse::ui.panel.materials.folder') }}</span>
                @if ($folders->isNotEmpty())
                    <div class="mb-2 flex gap-4 text-sm">
                        <label class="flex items-center gap-1.5"><input type="radio" x-model="mode" value="existing" class="accent-teal-700"> {{ __('cse::ui.panel.materials.existing') }}</label>
                        <label class="flex items-center gap-1.5"><input type="radio" x-model="mode" value="new" class="accent-teal-700"> {{ __('cse::ui.panel.materials.new_folder') }}</label>
                    </div>
                    <select name="folder" class="{{ $field }}" x-show="! newFolder" x-bind:disabled="newFolder">
                        @foreach ($folders as $slug => $folder)<option value="{{ $slug }}" @selected(old('folder') === $slug)>{{ $folder['name'] }}</option>@endforeach
                    </select>
                @endif
                <div class="grid gap-2 sm:grid-cols-2" x-show="newFolder" x-cloak>
                    <input type="text" name="folder_new" value="{{ old('folder_new') }}" placeholder="{{ __('cse::ui.panel.materials.folder_en') }}" class="{{ $field }}" x-bind:disabled="! newFolder">
                    <input type="text" name="folder_new_bn" value="{{ old('folder_new_bn') }}" placeholder="{{ __('cse::ui.panel.materials.folder_bn') }}" class="{{ $field }}" x-bind:disabled="! newFolder">
                </div>
            </div>

            <label class="mt-4 block"><span class="{{ $label }}">{{ __('cse::ui.panel.materials.title') }}</span>
                <input type="text" name="title" value="{{ old('title') }}" class="{{ $field }}" placeholder="{{ __('cse::ui.panel.materials.title_hint') }}"></label>
            <label class="mt-4 block"><span class="{{ $label }}">{{ __('cse::ui.panel.materials.source') }}</span>
                <input type="text" name="source" value="{{ old('source') }}" class="{{ $field }}"></label>

            <button type="submit" class="mt-5 inline-flex min-h-11 w-full cursor-pointer items-center justify-center rounded-xl bg-accent px-5 font-semibold text-on-accent hover:bg-accent-hover">{{ __('cse::ui.panel.materials.upload') }}</button>
        </form>

        <section class="rounded-card border border-line bg-surface shadow-card">
            <h2 class="border-b border-line px-5 py-4 text-lg font-bold text-ink">{{ __('cse::ui.panel.materials.list', ['count' => $materials->count()]) }}</h2>
            <ul class="divide-y divide-line">
                @forelse ($materials as $material)
                    <li class="px-5 py-3" x-data="{ editing: false }">
                        <div class="flex flex-wrap items-center gap-3" x-show="! editing">
                            <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-accent-soft text-[10px] font-bold text-accent-ink">PDF</span>
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('cse.materials.file', [$material->folder, $material->file_name]) }}" target="_blank" rel="noopener" class="block truncate font-semibold text-ink hover:underline">{{ $material->title }}</a>
                                <p class="truncate text-xs text-ink-subtle">{{ $material->folder_name }} · {{ $material->file_name }} · {{ number_format($material->bytes / 1048576, 1) }} MB{{ $material->source ? ' · '.$material->source : '' }}</p>
                            </div>
                            <button type="button" x-on:click="editing = true" class="inline-flex min-h-9 cursor-pointer items-center rounded-lg px-3 text-sm font-semibold text-ink-muted hover:bg-surface-muted">{{ __('cse::ui.panel.edit') }}</button>
                            <form method="POST" action="{{ route('cse.panel.materials.destroy', $material) }}" x-on:submit="if (! confirm(@js(__('cse::ui.panel.confirm_delete')))) $event.preventDefault()">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex min-h-9 cursor-pointer items-center rounded-lg px-3 text-sm font-semibold text-rose-600 hover:bg-rose-500/10">{{ __('cse::ui.panel.delete') }}</button>
                            </form>
                        </div>
                        <form method="POST" action="{{ route('cse.panel.materials.update', $material) }}" x-show="editing" x-cloak class="grid gap-2 md:grid-cols-[1fr_1fr_12rem_auto]">
                            @csrf
                            @method('PUT')
                            <input type="text" name="title" value="{{ $material->title }}" required class="{{ $field }}" aria-label="{{ __('cse::ui.panel.materials.title') }}">
                            <input type="text" name="source" value="{{ $material->source }}" class="{{ $field }}" aria-label="{{ __('cse::ui.panel.materials.source') }}" placeholder="{{ __('cse::ui.panel.materials.source') }}">
                            <select name="folder" class="{{ $field }}" aria-label="{{ __('cse::ui.panel.materials.folder') }}">
                                @foreach ($folders as $slug => $folder)<option value="{{ $slug }}" @selected($material->folder === $slug)>{{ $folder['name'] }}</option>@endforeach
                            </select>
                            <div class="flex gap-2">
                                <button type="submit" class="inline-flex h-11 cursor-pointer items-center rounded-xl bg-brand px-4 text-sm font-semibold text-brand-ink">{{ __('cse::ui.today.save') }}</button>
                                <button type="button" x-on:click="editing = false" class="inline-flex h-11 cursor-pointer items-center rounded-xl px-3 text-sm font-semibold text-ink-muted hover:bg-surface-muted">{{ __('cse::ui.panel.cancel') }}</button>
                            </div>
                        </form>
                    </li>
                @empty
                    <li class="px-5 py-6 text-ink-muted">{{ __('cse::ui.guide.materials.empty') }}</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-cse::layout>
