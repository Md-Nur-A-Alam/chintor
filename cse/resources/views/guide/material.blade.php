{{-- A PDF read inside the site: the browser's own viewer fills the page, with the folder's other files beside it. --}}
@php($fileUrl = route('cse.materials.file', [$material->folder, $material->file_name]))
<x-cse::layout :title="$material->title">
    <div class="flex flex-wrap items-center gap-3">
        <a href="{{ route('cse.materials') }}" class="text-sm font-semibold text-ink-muted hover:underline">← {{ __('cse::ui.guide.materials.title') }}</a>
        <h1 class="min-w-0 flex-1 truncate text-lg font-bold text-ink sm:text-xl" title="{{ $material->title }}">{{ $material->title }}</h1>
        <a href="{{ $fileUrl }}" target="_blank" rel="noopener" class="inline-flex min-h-10 items-center rounded-xl border border-line px-4 text-sm font-semibold text-ink hover:bg-surface-muted">{{ __('cse::ui.guide.materials.new_tab') }} ↗</a>
        <a href="{{ $fileUrl }}" download class="inline-flex min-h-10 items-center rounded-xl bg-accent px-4 text-sm font-semibold text-on-accent hover:bg-accent-hover">{{ __('cse::ui.guide.materials.download') }}</a>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-[16rem_minmax(0,1fr)]">
        <aside class="order-last lg:order-first">
            <p class="mb-2 px-2 text-xs font-semibold uppercase tracking-wide text-ink-subtle">{{ $material->folderLabel() }}</p>
            <ul class="grid gap-1 lg:max-h-[calc(100dvh-11rem)] lg:overflow-y-auto">
                @foreach ($siblings as $file)
                    @php($current = $file->is($material))
                    <li>
                        <a href="{{ route('cse.materials.view', [$file->folder, $file->file_name]) }}" @if ($current) aria-current="page" @endif
                           class="flex min-h-10 items-center gap-2 rounded-xl px-3 py-2 text-sm {{ $current ? 'bg-brand font-semibold text-brand-ink' : 'text-ink-muted hover:bg-surface-muted hover:text-ink' }}">
                            <span class="grid size-7 shrink-0 place-items-center rounded-md bg-accent-soft text-[10px] font-bold text-accent-ink">PDF</span>
                            <span class="line-clamp-2">{{ $file->title }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </aside>

        <div class="overflow-hidden rounded-card border border-line bg-surface-muted shadow-card">
            <iframe src="{{ $fileUrl }}#view=FitH" title="{{ $material->title }}" class="hidden h-[calc(100dvh-11rem)] min-h-[32rem] w-full md:block"></iframe>
            <div class="grid place-items-center gap-3 p-8 text-center md:hidden">
                <span class="grid size-16 place-items-center rounded-2xl bg-accent-soft text-sm font-bold text-accent-ink">PDF</span>
                <p class="text-sm text-ink-muted">{{ __('cse::ui.guide.materials.phone_hint') }}</p>
                <a href="{{ $fileUrl }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center rounded-xl bg-accent px-5 font-semibold text-on-accent">{{ __('cse::ui.guide.materials.open') }}</a>
            </div>
        </div>
    </div>
</x-cse::layout>
