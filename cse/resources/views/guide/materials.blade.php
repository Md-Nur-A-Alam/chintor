<x-cse::layout :title="__('cse::ui.guide.materials.title')">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-ink sm:text-3xl">{{ __('cse::ui.guide.materials.title') }}</h1>
            <p class="mt-2 max-w-3xl text-ink-muted">{{ __('cse::ui.guide.materials.subtitle') }}</p>
        </div>
        <a href="{{ route('cse.panel.materials') }}" class="inline-flex min-h-10 items-center rounded-xl bg-brand px-4 text-sm font-semibold text-brand-ink hover:opacity-90">{{ __('cse::ui.panel.materials.upload') }}</a>
    </div>

    @forelse ($folders as $files)
        <section class="mt-8">
            <h2 class="text-xl font-bold text-ink">{{ $files->first()->folderLabel() }} <span class="text-sm font-normal text-ink-subtle">({{ $files->count() }})</span></h2>
            <div class="mt-3 grid gap-3 md:grid-cols-2 2xl:grid-cols-3">
                @foreach ($files as $file)
                    <article class="flex items-center gap-4 rounded-card border border-line bg-surface p-4 shadow-card">
                        <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-accent-soft text-xs font-bold text-accent-ink">PDF</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold text-ink" title="{{ $file->title }}">{{ $file->title }}</p>
                            <p class="truncate text-sm text-ink-subtle">{{ collect([$file->source, number_format($file->bytes / 1048576, 1).' MB', $file->added_on ? __('cse::ui.guide.materials.added', ['date' => $file->added_on->translatedFormat('j M Y')]) : null])->filter()->implode(' · ') }}</p>
                        </div>
                        <a href="{{ route('cse.materials.file', [$file->folder, $file->file_name]) }}" target="_blank" rel="noopener" class="inline-flex min-h-10 shrink-0 items-center rounded-xl bg-accent px-4 text-sm font-semibold text-on-accent hover:bg-accent-hover">{{ __('cse::ui.guide.materials.download') }}</a>
                    </article>
                @endforeach
            </div>
        </section>
    @empty
        <p class="mt-8 text-ink-muted">{{ __('cse::ui.guide.materials.empty') }}</p>
    @endforelse
</x-cse::layout>
