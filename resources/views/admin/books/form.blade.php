@use('App\Enums\PublishStatus')

@php
    $isEditing = $book->exists;
    $samplePagesText = implode("\n", $book->sample_pages ?? []);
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
                            <label for="ebook-pdf" class="text-sm font-semibold text-ink">PDF ফাইল (ডাউনলোডের জন্য)</label>
                            <input id="ebook-pdf" type="file" name="ebook_pdf_file" accept="application/pdf" class="text-sm text-ink-muted">
                            @if ($book->ebook_pdf_path)
                                <p class="text-xs text-brand">আপলোড করা আছে: {{ basename($book->ebook_pdf_path) }}</p>
                                <x-form.checkbox name="ebook_pdf_remove" label="PDF সরিয়ে দিন" />
                            @endif
                            @error('ebook_pdf_file') <p class="text-sm text-accent-ink">{{ $message }}</p> @enderror
                            <x-form.select name="library_pdf_id" label="ফাইল লাইব্রেরি থেকে বাছুন" placeholder="— বাছুন —" :options="$libraryFiles['pdf'] ?? []" />
                            @error('library_pdf_id') <p class="text-sm text-accent-ink">{{ $message }}</p> @enderror
                        </div>
                        <div class="grid gap-2 rounded-2xl p-4 ring-1 ring-line ring-inset">
                            <label for="ebook-reader" class="text-sm font-semibold text-ink">অনলাইন রিডার (HTML ফাইল)</label>
                            <input id="ebook-reader" type="file" name="ebook_reader_file" accept=".html,.htm,text/html" class="text-sm text-ink-muted">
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

        <x-card title="ছবি">
            <div class="grid gap-4">
                <x-form.image name="cover" label="কভার" :value="$book->cover_url" />
                <x-form.select name="library_cover_id" label="কভার — ফাইল লাইব্রেরি থেকে বাছুন" placeholder="— বাছুন —" :options="$libraryFiles['cover'] ?? []" />
                @error('library_cover_id') <p class="text-sm text-accent-ink">{{ $message }}</p> @enderror
                <div class="grid gap-2">
                    <label class="text-sm font-medium text-ink" for="sample_images">ভেতরের পাতার ছবি আপলোড (সর্বোচ্চ ১০টি, একসাথে একাধিক বাছা যায়)</label>
                    <input id="sample_images" type="file" name="sample_images[]" accept="image/jpeg,image/png,image/webp" multiple class="text-sm text-ink-muted">
                    @error('sample_images') <p class="text-sm text-accent-ink">{{ $message }}</p> @enderror
                    @error('sample_images.*') <p class="text-sm text-accent-ink">{{ $message }}</p> @enderror
                </div>
                <x-form.textarea name="sample_pages" label="এখন যে পাতাগুলো আছে (প্রতি লাইনে একটি URL — মুছতে লাইন কেটে দিন, ক্রম বদলাতে উপর-নিচ করুন)" :value="$samplePagesText" rows="4" />
                <x-form.textarea name="preview_videos" label="ভিডিও প্রিভিউ — ইউটিউব লিংক (ঐচ্ছিক; প্রতি লাইনে একটি, সর্বোচ্চ ৫টি)" :value="old('preview_videos', implode("\n", $book->preview_videos ?? []))" rows="2" />
                <div class="grid gap-2">
                    <label class="text-sm font-medium text-ink" for="preview_pdf_file">অথবা ভেতরের পাতার প্রিভিউ PDF (সর্বোচ্চ ২০ MB)</label>
                    <input id="preview_pdf_file" type="file" name="preview_pdf_file" accept="application/pdf" class="text-sm text-ink-muted">
                    @error('preview_pdf_file') <p class="text-sm text-accent-ink">{{ $message }}</p> @enderror
                    @if ($book->preview_pdf_path)
                        <p class="text-sm text-ink-muted"><a href="{{ $book->previewPdfUrl() }}" target="_blank" class="font-semibold text-accent-ink underline">বর্তমান প্রিভিউ PDF</a>
                            · <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="preview_pdf_remove" value="1"> মুছে ফেলুন</label></p>
                    @endif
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
