<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreMediaRequest;
use App\Models\BookFile;
use App\Models\Media;
use App\Services\Media\MediaStorage;
use App\Services\Media\MediaStorageException;
use App\Services\Media\MediaUsage;
use App\Support\YouTube;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class MediaController extends Controller
{
    public function index(Request $request, MediaStorage $storage): View
    {
        $youtubeUrl = $request->string('youtube')->trim()->toString();
        $source = in_array($request->query('source'), ['images', 'avatars', 'books'], true) ? $request->query('source') : 'all';

        return view('admin.media.index', [
            'mediaItems' => $this->items($request, $source),
            'source' => $source,
            'counts' => [
                'all' => Media::count() + BookFile::count(),
                'images' => Media::where(fn ($query) => $query->whereNull('collection')->orWhere('collection', '!=', 'avatars'))->count(),
                'avatars' => Media::where('collection', 'avatars')->count(),
                'books' => BookFile::count(),
            ],
            'stats' => $this->typeStats(),
            'activeProvider' => $storage->activeProvider(),
            'youtubeUrl' => $youtubeUrl,
            'youtubeIsValid' => YouTube::isValid($youtubeUrl),
        ]);
    }

    /**
     * File counts by type across the whole library (images and book files).
     *
     * @return array{total: int, size: int, types: array<string, int>}
     */
    private function typeStats(): array
    {
        $types = ['webp' => 0, 'jpg' => 0, 'png' => 0, 'gif' => 0, 'pdf' => 0, 'html' => 0];
        $normalize = fn (string $extension): string => match (strtolower($extension)) {
            'jpeg', 'jpg' => 'jpg',
            'htm', 'html' => 'html',
            default => strtolower($extension),
        };

        $media = Media::query()->get(['mime_type', 'original_name', 'size']);
        $files = BookFile::query()->get(['name', 'size']);

        foreach ($media as $item) {
            $extension = $item->mime_type ? $normalize(str_replace('image/', '', $item->mime_type)) : $normalize(pathinfo((string) $item->original_name, PATHINFO_EXTENSION));
            $types[$extension] = ($types[$extension] ?? 0) + 1;
        }

        foreach ($files as $file) {
            $extension = $normalize(pathinfo($file->name, PATHINFO_EXTENSION));
            $types[$extension] = ($types[$extension] ?? 0) + 1;
        }

        return ['total' => $media->count() + $files->count(), 'size' => (int) $media->sum('size') + (int) $files->sum('size'), 'types' => $types];
    }

    /**
     * Everything uploaded to the site, newest first: images, profile
     * pictures and the book library files, filtered by the chosen source.
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function items(Request $request, string $source): LengthAwarePaginator
    {
        $items = new Collection;

        if ($source !== 'books') {
            $media = Media::query()->with('uploader')->when($source === 'avatars', fn ($query) => $query->where('collection', 'avatars'))
                ->when($source === 'images', fn ($query) => $query->where(fn ($inner) => $inner->whereNull('collection')->orWhere('collection', '!=', 'avatars')))
                ->get();

            $items = $items->concat($media->map(fn (Media $item): array => [
                'at' => $item->created_at,
                'url' => $item->url,
                'name' => $item->original_name,
                'label' => $item->collection === 'avatars' ? 'প্রোফাইল ছবি' : 'ছবি',
                'badge' => $item->provider,
                'size' => (int) $item->size,
                'delete' => route('admin.media.destroy', $item),
                'image' => true,
            ]));
        }

        if (in_array($source, ['all', 'books'], true) && $request->user()->can('books.manage')) {
            $items = $items->concat(BookFile::query()->get()->map(fn (BookFile $file): array => [
                'at' => $file->created_at,
                'url' => $file->url,
                'name' => $file->name,
                'label' => BookFile::Kinds[$file->kind]['label'] ?? $file->kind,
                'badge' => 'book',
                'size' => (int) $file->size,
                'delete' => route('admin.book-files.destroy', $file),
                'image' => $file->url !== null && in_array(strtolower(pathinfo($file->name, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp', 'gif'], true),
            ]));
        }

        $items = $items->sortByDesc('at')->values();
        $page = LengthAwarePaginator::resolveCurrentPage();

        return new LengthAwarePaginator($items->forPage($page, 24)->values(), $items->count(), 24, $page, ['path' => $request->url(), 'query' => $request->query()]);
    }

    public function store(StoreMediaRequest $request, MediaStorage $storage): RedirectResponse
    {
        try {
            $media = $storage->upload($request->file('image'), 'images', $request->user()->id);
        } catch (MediaStorageException $exception) {
            return back()->withErrors(['image' => $exception->getMessage()]);
        }

        if ($storage->lastFallbackReason !== null) {
            return back()
                ->with('status', 'ছবিটি এই সার্ভারে সেভ হয়েছে (ক্লাউড স্টোরেজ ব্যর্থ হয়েছে)।')
                ->withErrors(['general' => $storage->lastFallbackReason]);
        }

        return back()->with('status', "ছবি আপলোড হয়েছে ({$media->provider})।");
    }

    public function destroy(Request $request, Media $media, MediaStorage $storage, MediaUsage $usage): RedirectResponse
    {
        abort_unless($request->user()->can('media.manage'), 403);

        $url = $media->url;
        $imgbbDeleteUrl = $media->provider === Media::ProviderImgbb ? $media->delete_url : null;

        try {
            $storage->delete($media);
        } catch (MediaStorageException $exception) {
            return back()->withErrors(['image' => $exception->getMessage()]);
        }

        $cleared = $url ? $usage->clear($url) : 0;

        $message = $cleared > 0
            ? 'ছবিটি মুছে ফেলা হয়েছে এবং ওয়েবসাইটের '.$cleared.'টি জায়গা থেকেও সরানো হয়েছে।'
            : 'ছবিটি মুছে ফেলা হয়েছে।';

        if ($imgbbDeleteUrl !== null) {
            $message .= ' ImgBB নিজে থেকে ছবি মুছতে দেয় না, তাই ছবিটি ImgBB-তে এখনো আছে। পুরোপুরি মুছতে এই লিংক খুলে ডিলিট চাপুন: '.$imgbbDeleteUrl;
        }

        return back()->with('status', $message);
    }
}
