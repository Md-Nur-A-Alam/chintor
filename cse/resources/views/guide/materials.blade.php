@php($locale = app()->getLocale())
<x-cse::layout :title="__('cse::ui.guide.materials.title')">
    <h1 class="text-2xl font-bold text-ink sm:text-3xl">{{ __('cse::ui.guide.materials.title') }}</h1>
    <p class="mt-2 max-w-3xl text-ink-muted">{{ __('cse::ui.guide.materials.subtitle') }}</p>

    @foreach ($folders as $folder)
        <section class="mt-8">
            <h2 class="text-xl font-bold text-ink">{{ $folder['name'][$locale] ?? $folder['name']['en'] ?? $folder['id'] }}</h2>
            <div class="mt-3 space-y-3">
                @forelse ($folder['files'] ?? [] as $file)
                    <article class="flex flex-wrap items-center justify-between gap-3 rounded-card border border-line bg-surface p-4 shadow-card">
                        <div class="min-w-0">
                            <p class="font-semibold text-ink">{{ $file['title'] }}</p>
                            <p class="text-sm text-ink-subtle">{{ collect([$file['source'][$locale] ?? $file['source']['en'] ?? null, number_format(($file['bytes'] ?? 0) / 1048576, 1).' MB', ! empty($file['added']) ? __('cse::ui.guide.materials.added', ['date' => \Illuminate\Support\Carbon::parse($file['added'])->translatedFormat('j M Y')]) : null])->filter()->implode(' · ') }}</p>
                        </div>
                        <a href="{{ route('cse.materials.file', [$folder['id'], $file['name']]) }}" target="_blank" rel="noopener" class="inline-flex min-h-10 items-center rounded-xl bg-accent px-4 text-sm font-semibold text-on-accent hover:bg-accent-hover">{{ __('cse::ui.guide.materials.download') }}</a>
                    </article>
                @empty
                    <p class="text-ink-muted">{{ __('cse::ui.guide.materials.empty') }}</p>
                @endforelse
            </div>
        </section>
    @endforeach
</x-cse::layout>
