<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookFile;
use App\Services\BookFileLibrary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Books → File library: covers, PDFs and HTML readers uploaded in bulk,
 * waiting to be matched to books by file name (bulk book upload) or picked
 * by hand on the book form.
 */
class BookFileController extends Controller
{
    public function index(Request $request): View
    {
        $kind = in_array($request->query('kind'), array_keys(BookFile::Kinds), true) ? $request->query('kind') : null;

        $unused = $request->boolean('unused');

        return view('admin.book-files.index', [
            'files' => BookFile::query()->with('book')->when($kind, fn ($query) => $query->where('kind', $kind))->when($unused, fn ($query) => $query->whereNull('book_id'))->latest('id')->paginate(40)->withQueryString(),
            'kind' => $kind,
            'unused' => $unused,
            'stats' => $this->stats(),
        ]);
    }

    /**
     * Counts and sizes of the library, for the cards on top of the list.
     *
     * @return array{total: int, size: int, unused: int, kinds: array<string, array{count: int, size: int}>, extensions: array<string, int>}
     */
    private function stats(): array
    {
        $files = BookFile::query()->get(['kind', 'name', 'size', 'book_id']);

        return [
            'total' => $files->count(),
            'size' => (int) $files->sum('size'),
            'unused' => $files->whereNull('book_id')->count(),
            'kinds' => $files->groupBy('kind')->map(fn ($group): array => ['count' => $group->count(), 'size' => (int) $group->sum('size')])->all(),
            'extensions' => $files->countBy(fn (BookFile $file): string => strtolower(pathinfo($file->name, PATHINFO_EXTENSION)))->sortDesc()->all(),
        ];
    }

    public function store(Request $request, BookFileLibrary $library): RedirectResponse
    {
        $request->validate([
            'kind' => ['required', Rule::in(array_keys(BookFile::Kinds))],
            'files' => ['required', 'array', 'max:100'],
            'files.*' => ['file', 'max:204800'],
        ], [
            'files.required' => 'অন্তত একটি ফাইল বা ZIP বাছুন।',
        ]);

        $result = $library->storeUploads($request->string('kind')->toString(), $request->file('files'));

        $redirect = back()->with('status', count($result['stored']).'টি ফাইল আপলোড হয়েছে।');

        return $result['skipped'] === [] ? $redirect : $redirect->with('skipped', $result['skipped']);
    }

    public function destroy(BookFile $bookFile): RedirectResponse
    {
        $this->remove($bookFile);

        return back()->with('status', 'ফাইল মুছে ফেলা হয়েছে।');
    }

    /**
     * Delete every file of the chosen kind (or all kinds), e.g. to start a
     * fresh upload; books that used them lose the link.
     */
    public function destroyAll(Request $request): RedirectResponse
    {
        $request->validate(['kind' => ['nullable', Rule::in(array_keys(BookFile::Kinds))]]);

        $files = BookFile::query()->when($request->filled('kind'), fn ($query) => $query->where('kind', $request->string('kind')->toString()))->get();
        $files->each(fn (BookFile $file) => $this->remove($file));

        return back()->with('status', $files->count().'টি ফাইল মুছে ফেলা হয়েছে।');
    }

    /**
     * Remove the stored file and, if a book (even a deleted one) still
     * points to it, clear that link.
     */
    private function remove(BookFile $bookFile): void
    {
        $book = $bookFile->book_id === null ? null : Book::withTrashed()->find($bookFile->book_id);

        if ($book !== null) {
            $book->update(match ($bookFile->kind) {
                BookFile::Cover => ['cover_url' => $book->cover_url === $bookFile->url ? null : $book->cover_url],
                BookFile::Pdf => ['ebook_pdf_path' => $book->ebook_pdf_path === $bookFile->path ? null : $book->ebook_pdf_path],
                BookFile::Sample => ['sample_pages' => array_values(array_diff($book->sample_pages ?? [], [$bookFile->url]))],
                BookFile::Preview => ['preview_pdf_path' => $book->preview_pdf_path === $bookFile->path ? null : $book->preview_pdf_path],
                default => ['ebook_reader_path' => $book->ebook_reader_path === $bookFile->path ? null : $book->ebook_reader_path],
            });
        }

        Storage::disk($bookFile->disk)->delete($bookFile->path);
        $bookFile->delete();
    }
}
