<?php

namespace App\Http\Requests\Admin;

use App\Enums\PublishStatus;
use App\Http\Controllers\Admin\Concerns\HandlesImageInput;
use App\Models\Book;
use App\Support\TranslatableInput;
use App\Support\YouTube;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveBookRequest extends FormRequest
{
    use HandlesImageInput;

    public function authorize(): bool
    {
        return $this->user()?->can('books.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => Str::slug($this->input('slug') ?: $this->input('title.en', '')),
            'is_featured' => $this->boolean('is_featured'),
            'is_bundle' => $this->boolean('is_bundle'),
            'sells_print' => in_array($this->input('sale_formats'), ['print', 'both'], true),
            'sells_ebook' => in_array($this->input('sale_formats'), ['ebook', 'both'], true),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'slug' => ['required', 'alpha_dash', 'max:120', Rule::unique('books', 'slug')->ignore($this->route('book'))],
            'program_id' => ['nullable', Rule::exists('programs', 'id')],
            'title.bn' => ['required', 'string', 'max:200'],
            'title.en' => ['nullable', 'string', 'max:200'],
            'subtitle.*' => ['nullable', 'string', 'max:255'],
            'description.*' => ['nullable', 'string', 'max:5000'],
            'table_of_contents.*' => ['nullable', 'string', 'max:5000'],
            'audience.*' => ['nullable', 'string', 'max:5000'],
            'learnings.*' => ['nullable', 'string', 'max:5000'],
            'highlights.*' => ['nullable', 'string', 'max:5000'],
            'authors' => ['nullable', 'string', 'max:500'],
            'sample_pages' => ['nullable', 'string', 'max:5000'],
            'preview_videos' => ['nullable', 'string', 'max:2000'],
            'sample_images' => ['nullable', 'array', 'max:10'],
            'sample_images.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'preview_pdf_file' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
            'preview_pdf_remove' => ['nullable', 'boolean'],
            'isbn' => ['nullable', 'string', 'max:20'],
            'pages' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'edition' => ['nullable', 'string', 'max:50'],
            'published_year' => ['nullable', 'integer', 'between:2000,2100'],
            'class_from' => ['nullable', 'integer', 'between:0,12'],
            'class_to' => ['nullable', 'integer', 'between:0,12'],
            'sale_formats' => ['required', Rule::in(['print', 'ebook', 'both'])],
            'regular_price' => [Rule::requiredIf($this->boolean('sells_print')), 'nullable', 'integer', 'min:0', 'max:1000000'],
            'discounted_price' => ['nullable', 'integer', 'min:0', 'lt:regular_price'],
            'stock_quantity' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'sells_print' => ['boolean'],
            'sells_ebook' => ['boolean'],
            'ebook_regular_price' => [Rule::requiredIf($this->boolean('sells_ebook')), 'nullable', 'integer', 'min:0', 'max:1000000'],
            'ebook_discounted_price' => ['nullable', 'integer', 'min:0', 'lt:ebook_regular_price'],
            'discount_starts_at' => ['nullable', 'date'],
            'discount_ends_at' => ['nullable', 'date', 'after:discount_starts_at'],
            'ebook_discount_starts_at' => ['nullable', 'date'],
            'ebook_discount_ends_at' => ['nullable', 'date', 'after:ebook_discount_starts_at'],
            'ebook_pdf_file' => ['nullable', 'file', 'extensions:pdf', 'max:102400'],
            'ebook_reader_file' => ['nullable', 'file', 'extensions:html,htm', 'max:51200'],
            'ebook_pdf_remove' => ['nullable', 'boolean'],
            'ebook_reader_remove' => ['nullable', 'boolean'],
            'is_bundle' => ['boolean'],
            'bundle_book_ids' => ['nullable', 'array'],
            'bundle_book_ids.*' => ['integer', Rule::exists('books', 'id')->where('is_bundle', false)->whereNull('deleted_at')],
            'status' => ['required', Rule::enum(PublishStatus::class)],
            'is_featured' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'seo_title.*' => ['nullable', 'string', 'max:70'],
            'seo_description.*' => ['nullable', 'string', 'max:170'],
            ...self::libraryRules(),
            ...self::imageRules('cover'),
        ];
    }

    /**
     * Picks from the book file library: unused files of the right kind, or
     * the one this book already holds.
     *
     * @return array<string, array<int, mixed>>
     */
    private function libraryRules(): array
    {
        $book = request()->route('book');
        $rules = [];

        foreach (['cover' => 'cover', 'pdf' => 'pdf', 'html' => 'html'] as $field => $kind) {
            $rules["library_{$field}_id"] = ['nullable', 'integer', Rule::exists('book_files', 'id')->where('kind', $kind)->where(fn ($query) => $query->whereNull('book_id')->when($book instanceof Book, fn ($inner) => $inner->orWhere('book_id', $book->id)))];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    /**
     * At most ten preview pages in total, counting the ones already listed.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if (count($this->samplePageUrls()) + count($this->file('sample_images', [])) > 10) {
                $validator->errors()->add('sample_images', 'ভেতরের পাতার ছবি সব মিলিয়ে সর্বোচ্চ ১০টি রাখা যাবে।');
            }

            $videoLines = $this->previewVideoLines();

            if (count($videoLines) > 5) {
                $validator->errors()->add('preview_videos', 'ভিডিও সর্বোচ্চ ৫টি দেওয়া যাবে।');
            } elseif (array_filter($videoLines, fn (string $line): bool => ! YouTube::isValid($line)) !== []) {
                $validator->errors()->add('preview_videos', 'প্রতি লাইনে একটি করে সঠিক ইউটিউব লিংক দিন।');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'discounted_price.lt' => 'ডিসকাউন্টেড প্রাইস অবশ্যই মেইন প্রাইসের চেয়ে কম হতে হবে।',
            'sale_formats.required' => 'বইটি কোন ফরম্যাটে বিক্রি হবে, বাছুন।',
            'regular_price.required' => 'হার্ড কপি বিক্রি হলে হার্ড কপির দাম দিন।',
            'ebook_regular_price.required' => 'ই-বুক বিক্রি হলে ই-বুকের দাম দিন।',
            'discount_ends_at.after' => 'ছাড় শেষের সময় শুরুর সময়ের পরে হতে হবে।',
            'ebook_discount_ends_at.after' => 'ই-বুকের ছাড় শেষের সময় শুরুর সময়ের পরে হতে হবে।',
            'ebook_discounted_price.lt' => 'ই-বুকের ডিসকাউন্টেড প্রাইস অবশ্যই মেইন প্রাইসের চেয়ে কম হতে হবে।',
            'ebook_pdf_file.extensions' => 'ই-বুকের জন্য PDF ফাইল দিন।',
            'ebook_reader_file.extensions' => 'অনলাইন রিডারের জন্য HTML ফাইল দিন।',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function attributesForModel(): array
    {
        $status = PublishStatus::from($this->validated('status'));

        return [
            ...$this->safe()->only(['slug', 'program_id', 'isbn', 'pages', 'edition', 'published_year', 'class_from', 'class_to', 'discounted_price', 'is_featured', 'is_bundle', 'sells_print', 'sells_ebook', 'ebook_regular_price', 'ebook_discounted_price', 'discount_starts_at', 'discount_ends_at', 'ebook_discount_starts_at', 'ebook_discount_ends_at']),
            'regular_price' => (int) $this->validated('regular_price'),
            'stock_quantity' => (int) $this->validated('stock_quantity'),
            'title' => TranslatableInput::text($this->validated('title')),
            'subtitle' => TranslatableInput::text($this->validated('subtitle')),
            'description' => TranslatableInput::text($this->validated('description')),
            'table_of_contents' => TranslatableInput::lines($this->validated('table_of_contents')),
            'audience' => TranslatableInput::lines($this->validated('audience')),
            'learnings' => TranslatableInput::lines($this->validated('learnings')),
            'highlights' => TranslatableInput::lines($this->validated('highlights')),
            'sample_pages' => $this->samplePageUrls(),
            'preview_videos' => $this->previewVideoLines(),
            'seo_title' => TranslatableInput::text($this->validated('seo_title')),
            'seo_description' => TranslatableInput::text($this->validated('seo_description')),
            'status' => $status,
            'sort_order' => (int) $this->validated('sort_order'),
        ];
    }

    /**
     * Volumes inside a bundle, in the order ticked (a bundle never contains itself).
     *
     * @return list<int>
     */
    public function bundleBookIds(): array
    {
        if (! $this->boolean('is_bundle')) {
            return [];
        }

        $self = $this->route('book')?->id;

        return array_values(array_filter(
            array_unique(array_map('intval', $this->validated('bundle_book_ids') ?? [])),
            fn (int $id): bool => $id !== $self,
        ));
    }

    /**
     * @return list<string> Author names, comma separated in the form.
     */
    public function authorNames(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->validated('authors')))));
    }

    /**
     * @return list<string> One YouTube link per line, blanks dropped.
     */
    public function previewVideoLines(): array
    {
        $lines = preg_split('/\R/', (string) $this->input('preview_videos')) ?: [];

        return array_values(array_filter(array_map('trim', $lines), fn (string $line): bool => $line !== ''));
    }

    /**
     * @return list<string>
     */
    public function samplePageUrls(): array
    {
        $lines = preg_split('/\R/', (string) $this->validated('sample_pages')) ?: [];

        return array_values(array_filter(array_map('trim', $lines), fn (string $url) => filter_var($url, FILTER_VALIDATE_URL) !== false));
    }
}
