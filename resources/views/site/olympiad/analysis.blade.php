@use('App\Support\Localization')

{{-- The full BdMO question-analysis report, with a sticky contents list on wide screens. --}}
<x-layouts.app :title="__('site.olympiad.analysis_title')" :description="__('site.olympiad.subtitle')">
<x-site.olympiad-shell active="report">
    <x-site.page-hero :eyebrow="__('site.olympiad.title')" :title="$title ?: __('site.olympiad.analysis_title')">
        <div class="prose-chintor mt-4 max-w-3xl text-sm">{!! $intro !!}</div>
    </x-site.page-hero>

    <div class="container-page grid grid-cols-1 gap-10 py-10 lg:grid-cols-[16rem_1fr] lg:py-14">
        <nav aria-label="{{ __('site.olympiad.contents') }}" class="lg:sticky lg:top-28 lg:max-h-[calc(100dvh-8rem)] lg:self-start lg:overflow-y-auto">
            <details class="rounded-2xl bg-surface p-4 shadow-card ring-1 ring-line" open>
                <summary class="cursor-pointer font-bold text-ink lg:pointer-events-none lg:list-none">{{ __('site.olympiad.contents') }}</summary>
                <ol class="mt-3 grid gap-1 text-sm">
                    @foreach ($toc as $item)
                        <li><a href="#{{ $item['id'] }}" class="block rounded-lg px-2 py-1.5 text-ink-muted hover:bg-surface-muted hover:text-ink">{{ $item['title'] }}</a></li>
                    @endforeach
                </ol>
            </details>
            <div class="mt-4 grid gap-2">
                <x-button :href="Localization::route('olympiad.questions')" size="sm" class="w-full">{{ __('site.olympiad.browse_questions') }}</x-button>
                @if ($siteFeatures->enabled('books'))
                    <x-button :href="Localization::route('books.index')" variant="secondary" size="sm" class="w-full">{{ __('site.cta.explore_books') }}</x-button>
                @endif
            </div>
        </nav>

        <article class="prose-chintor prose-report min-w-0">
            {!! $html !!}
        </article>
    </div>
</x-site.olympiad-shell>
</x-layouts.app>
