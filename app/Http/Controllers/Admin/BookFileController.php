<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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

        return view('admin.book-files.index', [
            'files' => BookFile::query()->with('book')->when($kind, fn ($query) => $query->where('kind', $kind))->latest('id')->paginate(40)->withQueryString(),
            'kind' => $kind,
        ]);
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
        if ($bookFile->book_id !== null) {
            return back()->with('error', 'ফাইলটি একটি বইয়ে ব্যবহৃত। আগে বইয়ের এডিট পেজ থেকে সরান।');
        }

        Storage::disk($bookFile->disk)->delete($bookFile->path);
        $bookFile->delete();

        return back()->with('status', 'ফাইল মুছে ফেলা হয়েছে।');
    }
}
