@php
    $providerLabels = ['r2' => 'R2', 'imgbb' => 'ImgBB', 'local' => 'সার্ভার'];
@endphp

<x-layouts.admin title="মিডিয়া">
    <x-admin.page-header title="মিডিয়া লাইব্রেরি" description="ছবি আপলোড করুন, প্রিভিউ দেখুন ও URL কপি করুন।" />

    @php
        $digits = fn (int $number): string => \App\Support\Localization::digits($number);
        $imageTypeLabels = ['webp' => 'WebP', 'jpg' => 'JPG', 'png' => 'PNG', 'gif' => 'GIF'];
        $imageBreakdown = collect($imageTypeLabels)->map(fn (string $label, string $type): ?string => ($stats['imageTypes'][$type] ?? 0) > 0 ? $label.' '.$digits($stats['imageTypes'][$type]) : null)->filter()->implode(' · ');
        $cards = [
            ['label' => 'মোট ফাইল', 'value' => $digits($counts['all']), 'hint' => $digits((int) round($stats['size'] / 1024 / 1024)).' MB', 'href' => route('admin.media.index'), 'active' => $source === 'all'],
            ['label' => 'ছবি', 'value' => $digits($counts['images']), 'hint' => $imageBreakdown ?: 'ফাইল', 'href' => route('admin.media.index', ['source' => 'images']), 'active' => $source === 'images'],
            ['label' => 'PDF', 'value' => $digits($counts['pdf']), 'hint' => 'ফাইল', 'href' => route('admin.media.index', ['source' => 'pdf']), 'active' => $source === 'pdf'],
            ['label' => 'HTML ই-বুক', 'value' => $digits($counts['html']), 'hint' => 'ফাইল', 'href' => route('admin.media.index', ['source' => 'html']), 'active' => $source === 'html'],
            ['label' => 'ভিডিও', 'value' => $digits($stats['videos']), 'hint' => 'লিংক ব্যবহৃত'],
        ];
    @endphp

    <div class="mb-6 grid items-stretch gap-4 xl:grid-cols-[auto_minmax(0,1fr)]">
        <x-admin.stats :items="$cards" compact class="grid-cols-3! gap-2 sm:grid-cols-5! xl:w-[36rem] [&>*]:aspect-auto! [&>*]:min-h-24 [&>*]:break-words" />

        <section class="min-w-0 rounded-card border-2 border-accent bg-surface p-4 shadow-card">
            <form method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data" x-data="{ chosen: '' }" class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto]">
                @csrf
                <div class="sm:col-span-2">
                    <h2 class="text-lg font-bold text-ink">ছবি আপলোড</h2>
                    <p class="mt-0.5 text-sm text-ink-muted">এখন জমা হবে: {{ $providerLabels[$activeProvider] }} · JPG, PNG, WebP, GIF · সর্বোচ্চ ৫ MB</p>
                </div>
                <input id="media-image" type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" required class="sr-only" x-on:change="chosen = $el.files[0]?.name ?? ''">
                <label for="media-image" class="inline-flex min-h-11 min-w-0 cursor-pointer items-center justify-center gap-2 rounded-full px-5 text-sm font-semibold text-ink ring-1 ring-line-strong ring-inset hover:bg-surface-muted">
                    <x-icon name="upload" class="size-4 shrink-0" /> <span class="truncate" x-text="chosen || 'ফাইল বাছুন'">ফাইল বাছুন</span>
                </label>
                <x-button type="submit">আপলোড</x-button>
                @error('image')
                    <p class="text-sm text-accent-ink sm:col-span-2">{{ $message }}</p>
                @enderror
            </form>
        </section>
    </div>

    <nav class="mb-4 flex flex-wrap gap-2" aria-label="ফিল্টার">
        @foreach (['all' => 'সব', 'images' => 'ছবি', 'avatars' => 'প্রোফাইল ছবি', 'pdf' => 'PDF', 'html' => 'HTML ই-বুক', 'books' => 'বইয়ের ফাইল'] as $key => $label)
            <a
                href="{{ route('admin.media.index', $key === 'all' ? [] : ['source' => $key]) }}"
                @class([
                    'inline-flex min-h-9 items-center gap-2 rounded-full px-4 text-sm font-semibold ring-1 ring-inset',
                    'bg-brand text-brand-ink ring-transparent' => $source === $key,
                    'bg-surface text-ink-muted ring-line hover:text-ink' => $source !== $key,
                ])
            >{{ $label }} <span class="text-xs opacity-80">{{ \App\Support\Localization::digits($counts[$key]) }}</span></a>
        @endforeach
    </nav>

    @if ($mediaItems->isEmpty())
        <x-card><p class="py-8 text-center text-ink-subtle">এখনো কোনো ফাইল আপলোড হয়নি।</p></x-card>
    @else
        <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
            @foreach ($mediaItems as $item)
                <li x-data="{ copied: false }" class="overflow-hidden rounded-card bg-surface shadow-card ring-1 ring-line">
                    @if ($item['image'])
                        <a href="{{ $item['url'] }}" target="_blank" rel="noopener" class="block aspect-square bg-surface-muted">
                            <img src="{{ $item['url'] }}" alt="{{ $item['name'] }}" loading="lazy" class="size-full object-cover">
                        </a>
                    @else
                        <div class="grid aspect-square place-items-center bg-surface-muted text-center text-ink-muted">
                            <div class="grid justify-items-center gap-2 p-3">
                                <x-icon name="file" class="size-10" />
                                <span class="text-xs font-semibold uppercase">{{ pathinfo($item['name'], PATHINFO_EXTENSION) }}</span>
                            </div>
                        </div>
                    @endif
                    <div class="grid gap-2 p-3">
                        <div class="flex items-center justify-between gap-2">
                            <p class="truncate text-xs text-ink-muted" title="{{ $item['name'] }}">{{ $item['name'] }}</p>
                            <x-badge>{{ $item['badge'] === 'book' ? 'বই' : ($providerLabels[$item['badge']] ?? $item['badge']) }}</x-badge>
                        </div>
                        <p class="text-xs text-ink-subtle">{{ $item['label'] }} · {{ \App\Support\Localization::digits(number_format($item['size'] / 1024 / 1024, 2)) }} MB</p>
                        <div class="flex gap-1.5">
                            @if ($item['url'])
                                <button
                                    type="button"
                                    x-on:click="navigator.clipboard.writeText(@js($item['url'])); copied = true; setTimeout(() => copied = false, 1500)"
                                    class="inline-flex flex-1 cursor-pointer items-center justify-center gap-1 rounded-lg px-2 py-1.5 text-xs font-semibold ring-1 ring-line ring-inset hover:bg-surface-muted"
                                >
                                    <x-icon name="copy" class="size-3.5" />
                                    <span x-text="copied ? 'কপি হয়েছে' : 'URL কপি'">URL কপি</span>
                                </button>
                            @else
                                <span class="inline-flex flex-1 items-center justify-center rounded-lg px-2 py-1.5 text-xs text-ink-subtle ring-1 ring-line ring-inset">প্রাইভেট ফাইল</span>
                            @endif
                            <form method="POST" action="{{ $item['delete'] }}" onsubmit="return confirm('ফাইলটি মুছে ফেলবেন?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="grid size-8 cursor-pointer place-items-center rounded-lg text-accent-ink ring-1 ring-line ring-inset hover:bg-accent-soft">
                                    <x-icon name="trash" class="size-3.5" />
                                    <span class="sr-only">মুছুন</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $mediaItems->links() }}</div>
    @endif
</x-layouts.admin>
