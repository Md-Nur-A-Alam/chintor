<x-layouts.admin title="GitHub ও Hostinger গাইড">
    <x-admin.page-header title="ডেভেলপার গাইড" description="উৎস: resources/docs/git-hostinger-guide.md — ব্রাঞ্চ, মার্জ, push/pull, লাইভ করা আর প্রতিটি সমস্যার সমাধান।" />

    @include('admin.developer._guide-tabs')

    <div class="grid items-start gap-6 xl:grid-cols-[17rem_minmax(0,1fr)]">
        {{-- Side table of contents (large screens); the guide's own contents list serves phones. --}}
        <aside class="sticky top-20 hidden max-h-[calc(100dvh-6rem)] overflow-y-auto rounded-2xl bg-surface p-3 shadow-card ring-1 ring-line xl:block" aria-label="এই গাইডের অংশগুলো">
            <p class="px-2 pt-1 pb-2 text-xs font-semibold tracking-wide text-ink-subtle">অংশগুলো</p>
            <ol class="grid gap-0.5 text-sm">
                @foreach ($sections as $section)
                    <li>
                        <a href="#{{ $section['id'] }}" class="block rounded-lg px-2 py-1.5 text-ink-muted hover:bg-surface-muted hover:text-ink">{{ $section['title'] }}</a>
                    </li>
                @endforeach
            </ol>
        </aside>

        <x-card>
            <!--no-translate--><article class="prose-chintor prose-guide max-w-none">{!! $html !!}</article><!--/no-translate-->
        </x-card>
    </div>
</x-layouts.admin>
