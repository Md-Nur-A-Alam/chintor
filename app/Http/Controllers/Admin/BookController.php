<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PublishStatus;
use App\Http\Controllers\Admin\Concerns\HandlesImageInput;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveBookRequest;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookFile;
use App\Models\Program;
use App\Services\BookFileLibrary;
use App\Services\Media\MediaStorage;
use App\Services\Media\MediaStorageException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookController extends Controller
{
    use HandlesImageInput;

    public function index(): View
    {
        return view('admin.books.index', [
            'books' => Book::query()->with('authors')->orderBy('sort_order')->paginate(25),
        ]);
    }

    public function create(): View
    {
        return view('admin.books.form', [
            'book' => new Book(['status' => PublishStatus::Draft, 'stock_quantity' => 0, 'language' => 'bn', 'sells_print' => true]),
            'programs' => Program::orderBy('sort_order')->get(),
            'volumes' => $this->volumeOptions(),
            'libraryFiles' => $this->libraryFiles(),
        ]);
    }

    public function store(SaveBookRequest $request): RedirectResponse
    {
        $book = Book::create([
            ...$request->attributesForModel(),
            'cover_url' => $this->resolveImageUrl($request, 'cover'),
            'published_at' => $request->validated('status') === PublishStatus::Published->value ? now() : null,
        ]);

        $this->syncAuthors($book, $request->authorNames());
        $this->syncBundle($book, $request->bundleBookIds());
        $book->update($this->ebookFiles($request, $book));
        $book->update($this->previewFiles($request, $book));
        $this->applyLibraryPicks($request, $book);

        return to_route('admin.books.index')->with('status', 'বই যোগ হয়েছে।');
    }

    public function edit(Book $book): View
    {
        return view('admin.books.form', [
            'book' => $book->load(['authors', 'bundleItems']),
            'programs' => Program::orderBy('sort_order')->get(),
            'volumes' => $this->volumeOptions($book),
            'libraryFiles' => $this->libraryFiles($book),
        ]);
    }

    public function update(SaveBookRequest $request, Book $book): RedirectResponse
    {
        $book->update([
            ...$request->attributesForModel(),
            'cover_url' => $this->resolveImageUrl($request, 'cover', $book->cover_url),
            'published_at' => $book->published_at ?? ($request->validated('status') === PublishStatus::Published->value ? now() : null),
        ]);

        $this->syncAuthors($book, $request->authorNames());
        $this->syncBundle($book, $request->bundleBookIds());
        $book->update($this->ebookFiles($request, $book));
        $book->update($this->previewFiles($request, $book));
        $this->applyLibraryPicks($request, $book);

        return back()->with('status', 'বইয়ের তথ্য আপডেট হয়েছে।');
    }

    /**
     * Quick switch from the book list: sell the printed copy, the e-book or both.
     */
    public function updateFormats(Request $request, Book $book): RedirectResponse
    {
        $sellsPrint = $request->boolean('sells_print');
        $sellsEbook = $request->boolean('sells_ebook');

        if (! $sellsPrint && ! $sellsEbook) {
            return back()->withErrors(['general' => 'কমপক্ষে একটি ফরম্যাট (হার্ড কপি বা ই-বুক) চালু রাখুন।']);
        }

        if ($sellsEbook && $book->ebook_regular_price === null) {
            return back()->withErrors(['general' => 'ই-বুকের দাম দেওয়া নেই। আগে বইটি এডিট করে ই-বুকের দাম দিন।']);
        }

        $book->update(['sells_print' => $sellsPrint, 'sells_ebook' => $sellsEbook]);

        return back()->with('status', '“'.$book->translate('title', 'bn').'” বইয়ের ফরম্যাট সেভ হয়েছে।');
    }

    public function destroy(Book $book): RedirectResponse
    {
        $book->delete();

        return to_route('admin.books.index')->with('status', 'বইটি মুছে ফেলা হয়েছে।');
    }

    /**
     * @param  list<int>  $bookIds
     */
    private function syncBundle(Book $book, array $bookIds): void
    {
        $book->bundleItems()->sync(collect($bookIds)->mapWithKeys(fn (int $id, int $index) => [$id => ['sort_order' => $index]])->all());
    }

    /**
     * E-book files go to the private disk (storage/app/private/ebooks/<slug>/),
     * never under public/; buyers get them through EbookController.
     *
     * @return array{ebook_pdf_path: ?string, ebook_reader_path: ?string}
     */
    private function ebookFiles(SaveBookRequest $request, Book $book): array
    {
        $paths = ['ebook_pdf_path' => $book->ebook_pdf_path, 'ebook_reader_path' => $book->ebook_reader_path];
        $files = ['ebook_pdf_path' => ['ebook_pdf', 'book.pdf'], 'ebook_reader_path' => ['ebook_reader', 'reader.html']];

        foreach ($files as $column => [$field, $name]) {
            if ($request->boolean("{$field}_remove") && $paths[$column] !== null) {
                if (! app(BookFileLibrary::class)->isLibraryPath($paths[$column])) {
                    Storage::disk('local')->delete($paths[$column]);
                }

                $paths[$column] = null;
            }

            if ($request->hasFile("{$field}_file")) {
                $paths[$column] = $request->file("{$field}_file")->storeAs("ebooks/{$book->id}", $name, 'local');
            }
        }

        return $paths;
    }

    /**
     * "Look inside" material: uploaded page images are appended to the pages
     * already listed, and the preview PDF lives under public/uploads (it is
     * meant to be seen by anyone, unlike the e-book itself).
     *
     * @return array{sample_pages: list<string>, preview_pdf_path: ?string}
     */
    private function previewFiles(SaveBookRequest $request, Book $book): array
    {
        $pages = $request->samplePageUrls();

        foreach ($request->file('sample_images', []) as $image) {
            try {
                $pages[] = app(MediaStorage::class)->upload($image, 'images', $request->user()?->id)->url;
            } catch (MediaStorageException $exception) {
                throw ValidationException::withMessages(['sample_images' => $exception->getMessage()]);
            }
        }

        $path = $book->preview_pdf_path;

        if ($request->boolean('preview_pdf_remove') && $path !== null) {
            app(BookFileLibrary::class)->isLibraryPath($path) || Storage::disk('uploads')->delete($path);
            $path = null;
        }

        if ($request->hasFile('preview_pdf_file')) {
            $path = $request->file('preview_pdf_file')->storeAs("previews/{$book->id}", 'preview-'.Str::random(6).'.pdf', 'uploads');
        }

        return ['sample_pages' => array_slice($pages, 0, 10), 'preview_pdf_path' => $path];
    }

    /**
     * Library files a book can still pick (unused ones, plus its own), by kind.
     *
     * @return array<string, array<int, string>>
     */
    private function libraryFiles(?Book $book = null): array
    {
        return BookFile::query()
            ->where(fn ($query) => $query->whereNull('book_id')->when($book?->exists, fn ($inner) => $inner->orWhere('book_id', $book->id)))
            ->orderBy('name')
            ->get()
            ->groupBy('kind')
            ->map(fn ($files) => $files->mapWithKeys(fn (BookFile $file): array => [$file->id => $file->name])->all())
            ->all();
    }

    /**
     * Link files picked from the file library, then free any library file
     * this book no longer points to (replaced or removed by hand).
     */
    private function applyLibraryPicks(SaveBookRequest $request, Book $book): void
    {
        $library = app(BookFileLibrary::class);

        foreach (['library_cover_id', 'library_pdf_id', 'library_html_id'] as $field) {
            if ($request->filled($field)) {
                $library->link($book, BookFile::findOrFail($request->integer($field)));
            }
        }

        $book->refresh();

        BookFile::query()->where('book_id', $book->id)->get()->each(function (BookFile $file) use ($book): void {
            $stillUsed = match ($file->kind) {
                BookFile::Cover => $book->cover_url === $file->url,
                BookFile::Pdf => $book->ebook_pdf_path === $file->path,
                BookFile::Sample => in_array($file->url, $book->sample_pages ?? [], true),
                BookFile::Preview => $book->preview_pdf_path === $file->path,
                default => $book->ebook_reader_path === $file->path,
            };

            $stillUsed || $file->update(['book_id' => null]);
        });
    }

    /**
     * Books that can go inside a bundle (single volumes, not this book).
     *
     * @return array<int, string>
     */
    private function volumeOptions(?Book $book = null): array
    {
        return Book::query()
            ->where('is_bundle', false)
            ->when($book, fn ($query) => $query->whereKeyNot($book->id))
            ->orderBy('sort_order')
            ->get()
            ->mapWithKeys(fn (Book $volume) => [$volume->id => trim($volume->translate('title', 'bn').' — '.$volume->translate('subtitle', 'bn'), ' —')])
            ->all();
    }

    /**
     * Authors are typed as names; unknown names become new authors.
     *
     * @param  list<string>  $names
     */
    private function syncAuthors(Book $book, array $names): void
    {
        $authorIds = collect($names)->map(function (string $name): int {
            $author = Author::query()->where('name->bn', $name)->first()
                ?? Author::create([
                    'name' => ['bn' => $name, 'en' => null],
                    'slug' => Str::slug($name) ?: 'author-'.Str::lower(Str::random(8)),
                ]);

            return $author->id;
        });

        $book->authors()->sync($authorIds);
    }
}
