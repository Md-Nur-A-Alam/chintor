@use('App\Enums\PublishStatus')

@php
    $isEditing = $book->exists;
    $samplePagesText = implode("\n", $book->sample_pages ?? []);
    $samplePagesList = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) old('sample_pages', $samplePagesText)) ?: [])));
    $previewVideosText = (string) old('preview_videos', implode("\n", $book->preview_videos ?? []));
    $saleFormats = old('sale_formats', match (true) {
        $book->sells_print && $book->sells_ebook => 'both',
        $book->sells_ebook => 'ebook',
        default => 'print',
    });
    $bundleIds = array_map('intval', old('bundle_book_ids', $book->bundleItems?->pluck('id')->all() ?? []));
@endphp

<x-layouts.admin :title="$isEditing ? 'বই এডিট' : 'নতুন বই'">
    <x-admin.page-header :title="$isEditing ? $book->translate('title', 'bn') : 'নতুন বই'" />

    <form method="POST" enctype="multipart/form-data" action="{{ $isEditing ? route('admin.books.update', $book) : route('admin.books.store') }}" class="grid gap-6">
        @csrf
        @if ($isEditing) @method('PUT') @endif

        <x-card title="বইয়ের তথ্য">
            <div class="grid gap-4">
                <x-form.translatable name="title" label="বইয়ের নাম" :value="$book->title" required />
                <x-form.translatable name="subtitle" label="সাবটাইটেল" :value="$book->subtitle" />
                <x-form.field name="authors" label="লেখক (কমা দিয়ে আলাদা করুন)" :value="$book->authors?->map->translate('name', 'bn')->join(', ')" />
                <x-form.translatable name="description" label="বই সম্পর্কে" :value="$book->description" :multiline="true" :rows="5" />
                <x-form.lines name="highlights" label="বইয়ের বিশেষত্ব (ক্রেতা কেন নেবে)" :value="$book->highlights" help="প্রতি লাইনে একটি করে। যেমন: হাতে লেখা ডায়েরির মতো পাতা।" />
                <x-form.lines name="learnings" label="এই বই থেকে কী শিখবে / উদ্দেশ্য" :value="$book->learnings" />
                <x-form.lines name="audience" label="কাদের জন্য" :value="$book->audience" help="প্রতি লাইনে একজন পাঠক। যেমন: ৩য়–৫ম শ্রেণির শিক্ষার্থী।" />
                <x-form.lines name="table_of_contents" label="সূচিপত্র" :value="$book->table_of_contents" />
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <x-form.select name="program_id" label="প্রোগ্রাম (ঐচ্ছিক)" :value="$book->program_id" placeholder="—" :options="$programs->mapWithKeys(fn ($program) => [$program->id => $program->translate('name', 'bn')])->all()" />
                    <x-form.field name="pages" type="number" label="পৃষ্ঠা" :value="$book->pages" />
                    <x-form.field name="edition" label="সংস্করণ" :value="$book->edition" />
                    <x-form.field name="isbn" label="ISBN" :value="$book->isbn" />
                </div>
            </div>
        </x-card>

        <div x-data="{ formats: @js($saleFormats) }" class="grid gap-6">
        <x-card title="কোন ফরম্যাটে বিক্রি হবে?" description="ওয়েবসাইটে বইটির শুধু বাছাই করা ফরম্যাটই দেখানো ও বিক্রি হবে।">
            <div class="grid gap-3 sm:grid-cols-3" role="radiogroup">
                @foreach (['print' => ['শুধু হার্ড কপি', 'ছাপা বই, কুরিয়ারে পাঠানো হয়'], 'ebook' => ['শুধু ই-বুক', 'অনলাইনে পড়া ও PDF'], 'both' => ['দুটোই', 'ক্রেতা নিজে বেছে নেবেন']] as $value => [$label, $hint])
                    <label class="flex cursor-pointer items-start gap-3 rounded-2xl p-4 ring-1 ring-line ring-inset has-checked:bg-brand-soft has-checked:ring-2 has-checked:ring-brand">
                        <input type="radio" name="sale_formats" value="{{ $value }}" x-model="formats" class="mt-1 size-4 accent-[var(--brand)]" @checked($saleFormats === $value)>
                        <span><span class="block font-semibold text-ink">{{ $label }}</span><span class="block text-sm text-ink-muted">{{ $hint }}</span></span>
                    </label>
                @endforeach
            </div>
            @error('sale_formats') <p class="mt-2 text-sm text-accent-ink">{{ $message }}</p> @enderror
        </x-card>

        <x-card title="হার্ড কপি (ছাপা বই)" description="কুরিয়ারে পাঠানো হয়; ডেলিভারি চার্জ জেলা অনুযায়ী যোগ হয়।" x-show="formats !== 'ebook'">
            <div class="grid gap-4">
                <div class="grid gap-4 sm:grid-cols-3">
                    <x-form.field name="regular_price" type="number" label="মেইন প্রাইস (৳)" :value="$book->regular_price" />
                    <x-form.field name="discounted_price" type="number" label="ডিসকাউন্টেড প্রাইস (৳)" :value="$book->discounted_price" />
                    <x-form.field name="stock_quantity" type="number" label="স্টক" :value="$book->stock_quantity" help="পেমেন্ট যাচাই হলে স্টক নিজে থেকে কমবে। সেটের ক্ষেত্রে প্রতিটি খণ্ডের স্টক কমে; সেটের নিজের স্টক লাগে না।" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-form.field name="discount_starts_at" type="datetime-local" label="ছাড় শুরু (ঐচ্ছিক)" :value="$book->discount_starts_at?->format('Y-m-d\TH:i')" help="ফাঁকা থাকলে সাথে সাথে শুরু।" />
                    <x-form.field name="discount_ends_at" type="datetime-local" label="ছাড় শেষ (ঐচ্ছিক)" :value="$book->discount_ends_at?->format('Y-m-d\TH:i')" help="দিলে ওয়েবসাইটে সেকেন্ড-গণনার কাউন্টডাউন দেখাবে, আর সময় শেষে দাম নিজে থেকে স্বাভাবিক হবে। ফাঁকা থাকলে ছাড় চলতেই থাকবে।" />
                </div>
            </div>
        </x-card>

        <x-card title="ই-বুক" x-show="formats !== 'print'" description="ই-বুক বিক্রির জন্য দাম আর ফাইল দুটোই লাগবে। ক্রেতা লগইন করে কেনেন; পেমেন্ট যাচাই হলে নিজের অ্যাকাউন্টের ই-বুক লাইব্রেরিতে অনলাইনে পড়তে ও PDF নামাতে পারেন। ফাইলগুলো ওয়েবসাইটের সার্ভারে লুকানো জায়গায় থাকে — সরাসরি লিংকে পাওয়া যায় না।">
            <div class="grid gap-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-form.field name="ebook_regular_price" type="number" label="মেইন প্রাইস (৳)" :value="$book->ebook_regular_price" />
                    <x-form.field name="ebook_discounted_price" type="number" label="ডিসকাউন্টেড প্রাইস (৳)" :value="$book->ebook_discounted_price" />
                    <x-form.field name="ebook_discount_starts_at" type="datetime-local" label="ছাড় শুরু (ঐচ্ছিক)" :value="$book->ebook_discount_starts_at?->format('Y-m-d\TH:i')" />
                    <x-form.field name="ebook_discount_ends_at" type="datetime-local" label="ছাড় শেষ (ঐচ্ছিক)" :value="$book->ebook_discount_ends_at?->format('Y-m-d\TH:i')" help="দিলে কাউন্টডাউন দেখাবে; সময় শেষে দাম নিজে থেকে স্বাভাবিক হবে।" />
                </div>
                @unless ($book->is_bundle)
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="grid gap-2 rounded-2xl p-4 ring-1 ring-line ring-inset">
                            <x-form.file name="ebook_pdf_file" label="PDF ফাইল (ডাউনলোডের জন্য)" accept="application/pdf" />
                            @if ($book->ebook_pdf_path)
                                <p class="text-xs text-brand">আপলোড করা আছে: {{ basename($book->ebook_pdf_path) }}</p>
                                <x-form.checkbox name="ebook_pdf_remove" label="PDF সরিয়ে দিন" />
                            @endif
                            @error('ebook_pdf_file') <p class="text-sm text-accent-ink">{{ $message }}</p> @enderror
                            <x-form.select name="library_pdf_id" label="ফাইল লাইব্রেরি থেকে বাছুন" placeholder="— বাছুন —" :options="$libraryFiles['pdf'] ?? []" />
                            @error('library_pdf_id') <p class="text-sm text-accent-ink">{{ $message }}</p> @enderror
                        </div>
                        <div class="grid gap-2 rounded-2xl p-4 ring-1 ring-line ring-inset">
                            <x-form.file name="ebook_reader_file" label="অনলাইন রিডার (HTML ফাইল)" accept=".html,.htm,text/html" />
                            @if ($book->ebook_reader_path)
                                <p class="text-xs text-brand">আপলোড করা আছে: {{ basename($book->ebook_reader_path) }}</p>
                                <x-form.checkbox name="ebook_reader_remove" label="রিডার সরিয়ে দিন" />
                            @endif
                            @error('ebook_reader_file') <p class="text-sm text-accent-ink">{{ $message }}</p> @enderror
                            <x-form.select name="library_html_id" label="ফাইল লাইব্রেরি থেকে বাছুন" placeholder="— বাছুন —" :options="$libraryFiles['html'] ?? []" />
                            @error('library_html_id') <p class="text-sm text-accent-ink">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @else
                    <p class="text-sm text-ink-muted">সেটের ই-বুক কিনলে ভেতরের প্রতিটি খণ্ডের ই-বুক খুলে যায় — তাই প্রতিটি খণ্ডে ফাইল থাকতে হবে।</p>
                @endunless
            </div>
        </x-card>
        </div>

        <x-card title="সেট (একাধিক খণ্ড একসাথে)" description="যেমন “৪ খণ্ডের সম্পূর্ণ সেট”। সেটের নিজস্ব দাম থাকে; ভেতরের খণ্ডগুলো নিচে বাছুন।">
            <div x-data="{ bundle: @js((bool) old('is_bundle', $book->is_bundle)) }" class="grid gap-4">
                <label class="inline-flex items-center gap-2.5 text-sm font-medium text-ink">
                    <input type="hidden" name="is_bundle" value="0">
                    <input type="checkbox" name="is_bundle" value="1" x-model="bundle" @checked(old('is_bundle', $book->is_bundle)) class="size-4 accent-[var(--accent)]">
                    এটি একটি সেট
                </label>
                <div x-show="bundle" x-cloak class="grid gap-2 sm:grid-cols-2">
                    @forelse ($volumes as $volumeId => $volumeTitle)
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl bg-surface-muted p-3 text-sm ring-1 ring-line has-[:checked]:bg-brand-soft has-[:checked]:ring-brand">
                            <input type="checkbox" name="bundle_book_ids[]" value="{{ $volumeId }}" @checked(in_array($volumeId, $bundleIds, true)) class="size-4 accent-[var(--brand)]">
                            {{ $volumeTitle }}
                        </label>
                    @empty
                        <p class="text-sm text-ink-subtle">আগে আলাদা খণ্ডগুলো যোগ করুন।</p>
                    @endforelse
                    @error('bundle_book_ids') <p class="text-sm text-accent-ink">{{ $message }}</p> @enderror
                </div>
            </div>
        </x-card>

        <x-card title="ছবি, ভিডিও ও প্রিভিউ" description="বইয়ের পেজের গ্যালারিতে কভার, ভিডিও ও ভেতরের পাতা এই ক্রমে দেখায়।">
            <div class="grid gap-6">
                <div class="grid gap-3">
                    <x-form.image name="cover" label="কভার" :value="$book->cover_url" />
                    <details class="rounded-xl bg-surface-muted/60 p-3 ring-1 ring-line ring-inset" @if ($errors->has('library_cover_id')) open @endif>
                        <summary class="cursor-pointer text-sm font-semibold text-ink">অথবা ফাইল লাইব্রেরি থেকে কভার বাছুন</summary>
                        <div class="mt-3">
                            <x-form.select name="library_cover_id" label="লাইব্রেরির কভার" placeholder="— বাছুন —" :options="$libraryFiles['cover'] ?? []" />
                            @error('library_cover_id') <p class="mt-1 text-sm text-accent-ink">{{ $message }}</p> @enderror
                        </div>
                    </details>
                </div>

                {{-- Preview video links, with a live check and player so staff see what visitors will. --}}
                <div
                    x-data="{
                        text: @js($previewVideosText),
                        playing: null,
                        get items() {
                            return this.text.split(/\r?\n/).map((line) => line.trim()).filter(Boolean).map((line) => ({ line, id: this.idOf(line) }));
                        },
                        idOf(url) {
                            const idPattern = /^[A-Za-z0-9_-]{11}$/;
                            if (idPattern.test(url)) { return url; }
                            try {
                                const link = new URL(url);
                                const host = link.hostname.replace(/^(www\.|m\.|music\.)/, '');
                                let found;
                                if (host === 'youtu.be') {
                                    found = link.pathname.match(/^\/([A-Za-z0-9_-]{11})/);
                                    return found ? found[1] : null;
                                }
                                if (host === 'youtube.com' || host === 'youtube-nocookie.com') {
                                    found = link.pathname.match(/^\/(?:embed|shorts|live|v)\/([A-Za-z0-9_-]{11})/);
                                    if (found) { return found[1]; }
                                    const value = link.searchParams.get('v');
                                    return value && idPattern.test(value) ? value : null;
                                }
                            } catch (error) {}
                            return null;
                        },
                    }"
                    class="grid gap-3 rounded-2xl p-4 ring-1 ring-line ring-inset"
                >
                    <div>
                        <label for="field-preview_videos" class="text-sm font-semibold text-ink">ভিডিও প্রিভিউ — ইউটিউব লিংক (ঐচ্ছিক)</label>
                        <p class="mt-0.5 text-xs text-ink-subtle">প্রতি লাইনে একটি লিংক, সর্বোচ্চ ৫টি। নিচে সাথে সাথে প্রিভিউ দেখাবে; আনলিস্টেড ভিডিওও চলে।</p>
                    </div>
                    <textarea id="field-preview_videos" name="preview_videos" rows="2" x-model="text" placeholder="https://www.youtube.com/watch?v=..." class="w-full rounded-xl bg-surface px-3.5 py-2.5 text-ink ring-1 ring-line-strong outline-none ring-inset placeholder:text-ink-subtle focus:ring-2 focus:ring-focus"></textarea>
                    @error('preview_videos') <p class="text-sm text-accent-ink">{{ $message }}</p> @enderror

                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3" x-show="items.length" x-cloak>
                        <template x-for="(item, index) in items" x-bind:key="index + item.line">
                            <div>
                                <template x-if="item.id">
                                    <div class="overflow-hidden rounded-xl bg-black ring-1 ring-line">
                                        <div class="relative aspect-video">
                                            <template x-if="playing === item.id">
                                                <iframe x-bind:src="'https://www.youtube-nocookie.com/embed/' + item.id + '?autoplay=1&rel=0'" title="ভিডিও প্রিভিউ" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen class="absolute inset-0 size-full"></iframe>
                                            </template>
                                            <template x-if="playing !== item.id">
                                                <button type="button" x-on:click="playing = item.id" class="group absolute inset-0 cursor-pointer" aria-label="প্রিভিউ চালান">
                                                    <img x-bind:src="'https://i.ytimg.com/vi/' + item.id + '/hqdefault.jpg'" alt="" class="size-full object-cover opacity-90">
                                                    <span class="absolute inset-0 grid place-items-center"><span class="grid size-12 place-items-center rounded-full bg-brand text-brand-ink shadow-card transition group-hover:scale-110"><svg viewBox="0 0 24 24" class="size-6 translate-x-0.5" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg></span></span>
                                                </button>
                                            </template>
                                        </div>
                                        <p class="bg-surface-muted px-3 py-1.5 text-xs font-semibold text-brand">✓ সঠিক লিংক — <span x-text="index + 1"></span> নম্বর ভিডিও</p>
                                    </div>
                                </template>
                                <template x-if="! item.id">
                                    <p class="rounded-xl bg-accent-soft px-3 py-2.5 text-sm font-medium text-accent-ink">✕ এটা ইউটিউব লিংক নয়: <span class="break-all" x-text="item.line"></span></p>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Look-inside page images as thumbnails: remove, reorder, open. --}}
                <div
                    x-data="{
                        pages: @js($samplePagesList),
                        remove(index) { this.pages.splice(index, 1); },
                        move(index, by) {
                            const target = index + by;
                            if (target < 0 || target >= this.pages.length) { return; }
                            [this.pages[index], this.pages[target]] = [this.pages[target], this.pages[index]];
                        },
                    }"
                    class="grid gap-3 rounded-2xl p-4 ring-1 ring-line ring-inset"
                >
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-sm font-semibold text-ink">ভেতরের পাতার ছবি</p>
                        <span class="rounded-full bg-surface-muted px-2.5 py-0.5 text-xs font-semibold text-ink-muted" x-text="pages.length + ' / ১০'"></span>
                    </div>

                    <p x-show="! pages.length" class="text-sm text-ink-subtle">এখনো কোনো পাতা যোগ করা হয়নি।</p>
                    <div class="grid grid-cols-3 gap-3 sm:grid-cols-4 lg:grid-cols-6" x-show="pages.length" x-cloak>
                        <template x-for="(url, index) in pages" x-bind:key="index + url">
                            <div class="relative aspect-[3/4] overflow-hidden rounded-lg bg-white ring-1 ring-line">
                                <a x-bind:href="url" target="_blank" rel="noopener" class="block size-full" aria-label="বড় করে দেখুন"><img x-bind:src="url" alt="" loading="lazy" class="size-full object-cover object-top"></a>
                                <span class="pointer-events-none absolute top-1 left-1 grid size-6 place-items-center rounded-full bg-black/65 text-xs font-bold text-white" x-text="index + 1"></span>
                                <button type="button" x-on:click="remove(index)" class="absolute top-1 right-1 grid size-6 cursor-pointer place-items-center rounded-full bg-accent text-sm font-bold text-white shadow-card hover:opacity-90" aria-label="ছবিটি মুছুন">×</button>
                                <div class="absolute inset-x-1 bottom-1 flex justify-between">
                                    <button type="button" x-on:click="move(index, -1)" x-bind:disabled="index === 0" class="grid size-7 cursor-pointer place-items-center rounded-full bg-black/65 text-white disabled:opacity-30" aria-label="আগে নিন"><x-icon name="chevron-left" class="size-4" /></button>
                                    <button type="button" x-on:click="move(index, 1)" x-bind:disabled="index === pages.length - 1" class="grid size-7 cursor-pointer place-items-center rounded-full bg-black/65 text-white disabled:opacity-30" aria-label="পরে নিন"><x-icon name="chevron-right" class="size-4" /></button>
                                </div>
                            </div>
                        </template>
                    </div>
                    <textarea name="sample_pages" hidden x-effect="$el.value = pages.join('\n')"></textarea>
                    <p class="text-xs text-ink-subtle">× চাপলে ছবিটি সরে (সেভ করলে কার্যকর হয়); তীর দিয়ে ক্রম বদলান।</p>

                    <x-form.file name="sample_images[]" id="sample_images" label="নতুন পাতার ছবি যোগ করুন (সব মিলিয়ে সর্বোচ্চ ১০টি; একসাথে একাধিক বাছা যায়)" accept="image/jpeg,image/png,image/webp" multiple />
                </div>

                <div class="grid gap-3 rounded-2xl p-4 ring-1 ring-line ring-inset">
                    <p class="text-sm font-semibold text-ink">প্রিভিউ PDF (ঐচ্ছিক)</p>
                    <p class="-mt-2 text-xs text-ink-subtle">ছবির সাথে বা ছবির বদলে দেওয়া যায়। বইয়ের পেজে "ভেতরের পাতা পড়ে দেখুন" বাটনে খোলে।</p>
                    @if ($book->preview_pdf_path)
                        <div class="flex flex-wrap items-center gap-3 rounded-xl bg-brand-soft/50 p-3 ring-1 ring-line ring-inset">
                            <x-icon name="file" class="size-5 text-brand" />
                            <span class="text-sm font-semibold text-ink">একটি প্রিভিউ PDF আপলোড করা আছে</span>
                            <x-button :href="$book->previewPdfUrl()" variant="secondary" size="sm" target="_blank" rel="noopener"><x-icon name="eye" class="size-4" /> দেখুন</x-button>
                            <label class="ml-auto inline-flex cursor-pointer items-center gap-2 text-sm text-ink-muted"><input type="checkbox" name="preview_pdf_remove" value="1" class="size-4 accent-[var(--accent)]"> মুছে ফেলুন</label>
                        </div>
                    @endif
                    <x-form.file name="preview_pdf_file" :label="$book->preview_pdf_path ? 'নতুন PDF দিয়ে বদলান (সর্বোচ্চ ২০ MB)' : 'PDF বাছুন (সর্বোচ্চ ২০ MB)'" accept="application/pdf" />
                </div>
            </div>
        </x-card>

        <x-card title="প্রকাশ ও SEO">
            <div class="grid gap-4">
                <div class="grid gap-4 md:grid-cols-3">
                    <x-form.select name="status" label="অবস্থা" :value="$book->status?->value" :options="PublishStatus::options()" />
                    <x-form.field name="slug" label="URL নাম (ইংরেজি)" :value="$book->slug" />
                    <x-form.field name="sort_order" type="number" label="ক্রম" :value="$book->sort_order ?? 0" />
                </div>
                <x-form.checkbox name="is_featured" label="হোম পেজে ফিচার করুন" :checked="$book->is_featured" />
                <x-form.translatable name="seo_title" label="SEO শিরোনাম" :value="$book->seo_title" />
                <x-form.translatable name="seo_description" label="SEO বিবরণ" :value="$book->seo_description" :multiline="true" :rows="2" />
            </div>
        </x-card>

        <div class="flex gap-3">
            <x-button type="submit">{{ $isEditing ? 'আপডেট করুন' : 'যোগ করুন' }}</x-button>
            <x-button :href="route('admin.books.index')" variant="secondary">ফিরে যান</x-button>
        </div>
    </form>

    @if ($isEditing)
        <form method="POST" action="{{ route('admin.books.destroy', $book) }}" onsubmit="return confirm('বইটি মুছে ফেলবেন?')" class="mt-8">
            @csrf @method('DELETE')
            <x-button type="submit" variant="ghost" size="sm" class="text-accent-ink"><x-icon name="trash" class="size-4" /> মুছে ফেলুন</x-button>
        </form>
    @endif
</x-layouts.admin>
