@use('App\Models\BookFile')
@use('App\Support\Localization')

<x-layouts.admin title="বইয়ের ফাইল লাইব্রেরি">
    <x-admin.page-header title="বইয়ের ফাইল লাইব্রেরি" description="কভার ছবি, PDF ও HTML ই-বুক একসাথে আপলোড করুন। পরে বাল্ক বই-আপলোডের Excel-এ ফাইলের হুবহু নাম লিখলে বইয়ের সাথে নিজে থেকে জুড়ে যাবে; না মিললে বইয়ের এডিট পেজ থেকে হাতে জুড়ুন।">
        <x-slot:actions>
            <x-button :href="route('admin.bulk-import.show', 'books')" size="sm"><x-icon name="plus" class="size-4" /> বই বাল্ক আপলোড</x-button>
        </x-slot:actions>
    </x-admin.page-header>

    @if (session('skipped'))
        <div class="mb-4 rounded-2xl bg-accent-soft p-4 text-sm text-accent-ink">
            <p class="font-semibold">এই ফাইলগুলো নেওয়া হয়নি:</p>
            <ul class="mt-1 list-disc pl-5">@foreach (session('skipped') as $item)<li>{{ $item }}</li>@endforeach</ul>
        </div>
    @endif
    @if (session('error'))<div class="mb-4 rounded-2xl bg-accent-soft p-4 text-sm font-semibold text-accent-ink">{{ session('error') }}</div>@endif

    <section class="mb-6 rounded-card border-2 border-accent bg-surface p-4 shadow-card">
        <form method="POST" action="{{ route('admin.book-files.store') }}" enctype="multipart/form-data" x-data="{ chosen: 0 }" class="grid items-center gap-3 lg:grid-cols-[minmax(0,2.2fr)_minmax(0,1.4fr)_auto_auto]">
            @csrf
            <div>
                <h2 class="text-lg font-bold text-ink">ফাইল আপলোড</h2>
                <p class="mt-0.5 text-sm text-ink-muted">একই ধরনের অনেকগুলো ফাইল একসাথে বাছুন, অথবা একটি <strong>ZIP</strong> দিন (ভেতরের ফোল্ডার উপেক্ষা করা হয়)।</p>
            </div>
            <select name="kind" required class="w-full rounded-2xl border border-line bg-surface-muted p-3 text-sm">
                @foreach (BookFile::Kinds as $key => $info)
                    <option value="{{ $key }}" @selected(old('kind', $kind) === $key)>{{ $info['label'] }} ({{ implode(', ', $info['extensions']) }})</option>
                @endforeach
            </select>
            <input id="library-files" type="file" name="files[]" multiple required accept=".jpg,.jpeg,.png,.webp,.pdf,.html,.htm,.zip" class="sr-only" x-on:change="chosen = $el.files.length">
            <label for="library-files" class="inline-flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-full px-4 text-sm font-semibold text-ink ring-1 ring-line-strong ring-inset hover:bg-surface-muted">
                <x-icon name="upload" class="size-4" /> ফাইল বাছুন <span x-show="chosen" x-cloak class="text-xs text-ink-muted" x-text="chosen + ' টি'"></span>
            </label>
            <x-button type="submit">আপলোড</x-button>
            @error('files')<p class="text-sm font-semibold text-accent-ink lg:col-span-4">{{ $message }}</p>@enderror
            @error('files.*')<p class="text-sm font-semibold text-accent-ink lg:col-span-4">{{ $message }}</p>@enderror
        </form>
    </section>

    @php
        $mb = fn (int $bytes): string => Localization::digits(number_format($bytes / 1024 / 1024, $bytes > 0 && $bytes < 1048576 ? 2 : 1)).' MB';
        $extensionCounts = collect($stats['extensions'])->map(fn (int $count, string $extension): string => strtoupper($extension).': '.Localization::digits($count))->implode(' · ');
        $shortLabels = ['cover' => 'কভার ছবি', 'pdf' => 'ই-বুক PDF', 'html' => 'HTML ই-বুক', 'sample' => 'ভেতরের পাতা', 'preview' => 'প্রিভিউ PDF'];
        $cards = [
            ['label' => 'মোট ফাইল', 'value' => Localization::digits($stats['total']), 'hint' => $mb($stats['size']), 'href' => route('admin.book-files.index'), 'active' => $kind === null && ! $unused],
            ['label' => 'ব্যবহার হয়নি', 'value' => Localization::digits($stats['unused']), 'hint' => 'জোড়া হয়নি', 'href' => route('admin.book-files.index', ['unused' => 1]), 'active' => $unused],
            ...collect(BookFile::Kinds)->map(fn (array $info, string $key): array => ['label' => $shortLabels[$key] ?? $info['label'], 'value' => Localization::digits($stats['kinds'][$key]['count'] ?? 0), 'hint' => $mb($stats['kinds'][$key]['size'] ?? 0), 'href' => route('admin.book-files.index', ['kind' => $key]), 'active' => $kind === $key])->values()->all(),
        ];
    @endphp

    <x-admin.stats :items="$cards" compact class="mb-2" />
    @if ($extensionCounts !== '')
        <p class="mb-6 text-sm text-ink-muted">ফরম্যাট অনুযায়ী: {{ $extensionCounts }}</p>
    @endif

    <div class="mb-3 flex flex-wrap gap-2 text-sm">
        <a href="{{ route('admin.book-files.index') }}" @class(['rounded-full px-3 py-1 ring-1 ring-line', 'bg-brand text-white' => $kind === null && ! $unused])>সব</a>
        @foreach (BookFile::Kinds as $key => $info)
            <a href="{{ route('admin.book-files.index', ['kind' => $key]) }}" @class(['rounded-full px-3 py-1 ring-1 ring-line', 'bg-brand text-white' => $kind === $key])>{{ $info['label'] }}</a>
        @endforeach
    </div>

    @if ($files->total() > 0 && ! $unused)
        <form method="POST" action="{{ route('admin.book-files.destroy-all') }}" class="mb-3 flex justify-end" onsubmit="return confirm(@js($kind ? 'এই ধরনের সব ফাইল মুছে ফেলবেন? বইয়ে ব্যবহৃত হলে বই থেকেও সরে যাবে।' : 'লাইব্রেরির সব ফাইল মুছে ফেলবেন? বইয়ে ব্যবহৃত হলে বই থেকেও সরে যাবে।'))">
            @csrf @method('DELETE')
            <input type="hidden" name="kind" value="{{ $kind }}">
            <x-button type="submit" variant="ghost" size="sm" class="text-accent-ink"><x-icon name="trash" class="size-4" /> {{ $kind ? 'এই ধরনের সব ফাইল মুছুন' : 'সব ফাইল মুছুন' }}</x-button>
        </form>
    @endif

    <x-admin.table>
        <x-slot:head>
            <tr><th class="px-4 py-3">ফাইল</th><th class="px-4 py-3">ধরন</th><th class="px-4 py-3">আকার</th><th class="px-4 py-3">অবস্থা</th><th class="px-4 py-3 text-right">অ্যাকশন</th></tr>
        </x-slot:head>
        @forelse ($files as $file)
            <tr>
                <td class="px-4 py-3 font-mono text-xs text-ink">{{ $file->name }}</td>
                <td class="px-4 py-3 text-ink-muted">{{ BookFile::Kinds[$file->kind]['label'] }}</td>
                <td class="px-4 py-3 text-ink-muted">{{ number_format($file->size / 1024 / 1024, 2) }} MB</td>
                <td class="px-4 py-3">
                    @if ($file->book)<x-badge tone="success">ব্যবহৃত: {{ $file->book->translate('title', 'bn') }}</x-badge>@else<x-badge tone="warning">ব্যবহার হয়নি</x-badge>@endif
                </td>
                <td class="px-4 py-3">
                    <div class="flex justify-end">
                        <form method="POST" action="{{ route('admin.book-files.destroy', $file) }}" onsubmit="return confirm(@js($file->book_id ? 'ফাইলটি এখন “'.$file->book?->translate('title', 'bn').'” বইয়ে ব্যবহৃত। মুছলে বই থেকেও এই ফাইল সরে যাবে। মুছবেন?' : 'মুছে ফেলবেন?'))">@csrf @method('DELETE')<x-button type="submit" variant="ghost" size="sm" class="text-accent-ink" aria-label="মুছুন"><x-icon name="trash" class="size-4" /></x-button></form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-4 py-8 text-center text-ink-muted">এখনো কোনো ফাইল নেই।</td></tr>
        @endforelse
    </x-admin.table>

    <div class="mt-4">{{ $files->links() }}</div>
</x-layouts.admin>
