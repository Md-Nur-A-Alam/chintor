<x-cse::layout :title="$note['title']">
    <h1 class="text-2xl font-bold text-ink sm:text-3xl">{{ __('cse::ui.guide.notes.title') }}</h1>
    <nav class="mt-4 flex flex-wrap gap-2">
        @foreach ($notes as $id => $item)
            <a href="{{ route('cse.notes', $id) }}" @if ($item['id'] === $note['id']) aria-current="page" @endif class="inline-flex min-h-11 items-center rounded-xl border px-4 font-semibold {{ $item['id'] === $note['id'] ? 'border-brand bg-brand text-brand-ink' : 'border-line bg-surface text-ink-muted hover:bg-surface-muted' }}">{{ app()->getLocale() === 'bn' && ! empty($item['bn']) ? $item['bn'] : $item['title'] }}</a>
        @endforeach
    </nav>
    @if (! empty($note['source']))<p class="mt-3 text-sm text-ink-subtle">{{ __('cse::ui.guide.notes.source', ['source' => $note['source']]) }}</p>@endif

    <div class="mt-5 grid gap-6 xl:grid-cols-4">
        <aside class="xl:sticky xl:top-20 xl:self-start">
            <x-cse::card :title="__('cse::ui.guide.notes.contents')">
                <ul class="max-h-[60vh] space-y-1 overflow-y-auto text-sm">
                    @foreach ($note['toc'] ?? [] as $entry)
                        <li><a href="#{{ $entry['id'] }}" class="flex min-h-9 items-center justify-between gap-2 rounded-lg px-2 text-ink-muted hover:bg-surface-muted hover:text-ink"><span>{{ $entry['title'] }}</span><span class="text-xs text-ink-subtle">{{ $entry['page'] }}</span></a></li>
                    @endforeach
                </ul>
            </x-cse::card>
        </aside>
        <div class="space-y-4 xl:col-span-3">
            @foreach ($pages as $page)
                <x-cse::card id="page-{{ $page['page'] }}" class="scroll-mt-24">
                    <p class="mb-2 text-xs font-semibold text-ink-subtle">{{ __('cse::ui.guide.notes.page', ['number' => $page['page']]) }}</p>
                    <div class="cse-prose">{!! $page['html'] !!}</div>
                </x-cse::card>
            @endforeach
        </div>
    </div>
</x-cse::layout>
