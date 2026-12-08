@use('App\Support\Localization')
@use('Illuminate\Support\Facades\Storage')

<x-site.account-shell :title="__('account.library.title')" :subtitle="__('account.library.subtitle')">
    <div class="grid gap-6">
        @if ($library->isEmpty() && $pendingTitles->isEmpty())
            <div class="grid justify-items-center gap-4 rounded-card bg-surface p-10 text-center shadow-card ring-1 ring-line">
                <span class="grid size-14 place-items-center rounded-2xl bg-brand-soft text-brand"><x-icon name="book" class="size-7" /></span>
                <p class="text-ink-muted">{{ __('account.library.empty') }}</p>
                <x-button :href="Localization::route('books.index')">{{ __('account.library.browse') }} <x-icon name="arrow-right" class="size-4" /></x-button>
            </div>
        @endif

        @if ($library->isNotEmpty())
            <ul class="grid gap-5 sm:grid-cols-2 2xl:grid-cols-3">
                @foreach ($library as ['book' => $book, 'order' => $order])
                    <li class="flex gap-4 rounded-card bg-surface p-4 shadow-card ring-1 ring-line">
                        @if ($book->cover_url)
                            <img src="{{ $book->cover_url }}" alt="" class="h-32 w-24 shrink-0 rounded-xl object-cover ring-1 ring-line" loading="lazy">
                        @else
                            <span class="grid h-32 w-24 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-teal-700 to-teal-950 p-2 text-center text-xs font-bold text-white">{{ $book->translate('title') }}</span>
                        @endif
                        <div class="flex min-w-0 flex-col">
                            <p class="font-semibold text-ink">{{ $book->translate('title') }}</p>
                            @if ($book->translate('subtitle'))
                                <p class="text-sm text-ink-muted">{{ $book->translate('subtitle') }}</p>
                            @endif
                            <p class="mt-1 font-mono text-xs text-ink-subtle">{{ __('account.library.from_order', ['reference' => $order->reference]) }}</p>
                            <div class="mt-auto flex flex-wrap gap-2 pt-3">
                                @if ($book->ebook_reader_path && Storage::disk('local')->exists($book->ebook_reader_path))
                                    <x-button :href="Localization::route('ebooks.read', ['order' => $order->ulid, 'book' => $book])" size="sm" target="_blank" rel="noopener">{{ __('site.book.read_online') }}</x-button>
                                @endif
                                @if ($book->ebook_pdf_path && Storage::disk('local')->exists($book->ebook_pdf_path))
                                    <x-button :href="Localization::route('ebooks.download', ['order' => $order->ulid, 'book' => $book])" size="sm" variant="secondary">PDF</x-button>
                                @endif
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($pendingTitles->isNotEmpty())
            <x-card :title="__('account.library.pending_title')">
                <ul class="grid gap-2 text-sm text-ink-muted">
                    @foreach ($pendingTitles as $title)
                        <li class="flex items-center gap-2"><x-icon name="clock" class="size-4 text-accent-ink" /> {{ $title }}</li>
                    @endforeach
                </ul>
            </x-card>
        @endif
    </div>
</x-site.account-shell>
