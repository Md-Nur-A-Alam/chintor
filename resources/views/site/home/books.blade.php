@use('App\Support\Localization')

@if ($books->isNotEmpty())
    <x-site.section :eyebrow="$section['eyebrow']" :title="$section['title']" :subtitle="$section['subtitle']" :band="$section['band']" :action-url="Localization::route('books.index')">
        {{-- Five books fill one row of five; otherwise centred rows of up to four, so no book sits alone. Full class names so Tailwind sees them. --}}
        @php($perRow = $books->count() % 5 === 0 ? 'lg:w-[calc(20%-1.2rem)]' : 'lg:w-[calc(25%-1.125rem)]')
        <div class="flex flex-wrap justify-center gap-6">
            @foreach ($books as $book)
                <x-reveal :index="$loop->index" class="w-[calc(50%-0.75rem)] {{ $perRow }}"><x-site.book-card :book="$book" /></x-reveal>
            @endforeach
        </div>
    </x-site.section>
@endif
