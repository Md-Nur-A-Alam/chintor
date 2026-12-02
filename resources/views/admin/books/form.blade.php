@use('App\Enums\PublishStatus')

@php
    $isEditing = $book->exists;
    $samplePagesText = implode("\n", $book->sample_pages ?? []);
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
                <x-form.lines name="table_of_contents" label="সূচিপত্র" :value="$book->table_of_contents" />
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <x-form.select name="program_id" label="প্রোগ্রাম (ঐচ্ছিক)" :value="$book->program_id" placeholder="—" :options="$programs->mapWithKeys(fn ($program) => [$program->id => $program->translate('name', 'bn')])->all()" />
                    <x-form.field name="pages" type="number" label="পৃষ্ঠা" :value="$book->pages" />
                    <x-form.field name="edition" label="সংস্করণ" :value="$book->edition" />
                    <x-form.field name="isbn" label="ISBN" :value="$book->isbn" />
                </div>
            </div>
        </x-card>

        <x-card title="হার্ড কপি (ছাপা বই)" description="কুরিয়ারে পাঠানো হয়; ডেলিভারি চার্জ জেলা অনুযায়ী যোগ হয়।">
            <div class="grid gap-4">
                <x-form.checkbox name="sells_print" label="হার্ড কপি বিক্রি চালু" :checked="$book->sells_print" />
                <div class="grid gap-4 sm:grid-cols-3">
                    <x-form.field name="regular_price" type="number" label="মেইন প্রাইস (৳)" :value="$book->regular_price" required />
                    <x-form.field name="discounted_price" type="number" label="ডিসকাউন্টেড প্রাইস (৳)" :value="$book->discounted_price" />
                    <x-form.field name="stock_quantity" type="number" label="স্টক" :value="$book->stock_quantity" required help="পেমেন্ট যাচাই হলে স্টক নিজে থেকে কমবে। সেটের ক্ষেত্রে প্রতিটি খণ্ডের স্টক কমে; সেটের নিজের স্টক লাগে না।" />
                </div>
            </div>
        </x-card>

        <x-card title="ই-বুক" description="মেইন প্রাইস দিলে ই-বুক বিক্রি চালু হয় (ফাইলও থাকতে হবে)। পেমেন্ট যাচাই হলে ক্রেতা অর্ডারের গোপন লিংকে অনলাইনে পড়তে ও PDF নামাতে পারেন। ফাইলগুলো ওয়েবসাইটের সার্ভারে লুকানো জায়গায় থাকে — সরাসরি লিংকে পাওয়া যায় না।">
            <div class="grid gap-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-form.field name="ebook_regular_price" type="number" label="মেইন প্রাইস (৳)" :value="$book->ebook_regular_price" help="ফাঁকা = ই-বুক বিক্রি বন্ধ।" />
                    <x-form.field name="ebook_discounted_price" type="number" label="ডিসকাউন্টেড প্রাইস (৳)" :value="$book->ebook_discounted_price" />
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
                        </div>
                        <div class="grid gap-2 rounded-2xl p-4 ring-1 ring-line ring-inset">
                            <label for="ebook-reader" class="text-sm font-semibold text-ink">অনলাইন রিডার (HTML ফাইল)</label>
                            <input id="ebook-reader" type="file" name="ebook_reader_file" accept=".html,.htm,text/html" class="text-sm text-ink-muted">
                            @if ($book->ebook_reader_path)
                                <p class="text-xs text-brand">আপলোড করা আছে: {{ basename($book->ebook_reader_path) }}</p>
                                <x-form.checkbox name="ebook_reader_remove" label="রিডার সরিয়ে দিন" />
                            @endif
                            @error('ebook_reader_file') <p class="text-sm text-accent-ink">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @else
                    <p class="text-sm text-ink-muted">সেটের ই-বুক কিনলে ভেতরের প্রতিটি খণ্ডের ই-বুক খুলে যায় — তাই প্রতিটি খণ্ডে ফাইল থাকতে হবে।</p>
                @endunless
            </div>
        </x-card>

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
                <x-form.textarea name="sample_pages" label="ভেতরের পাতার ছবি (প্রতি লাইনে একটি URL)" :value="$samplePagesText" rows="4" help="মিডিয়া লাইব্রেরিতে ছবি আপলোড করে URL কপি করে এখানে দিন।" />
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
