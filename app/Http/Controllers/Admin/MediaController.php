<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreMediaRequest;
use App\Models\BookFile;
use App\Models\LearningVideo;
use App\Models\Media;
use App\Services\Media\MediaStorage;
use App\Services\Media\MediaStorageException;
use App\Services\Media\MediaUsage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class MediaController extends Controller
{
    public function index(Request $request, MediaStorage $storage): View
    {
        $entries = $this->entries($request);
        $source = in_array($request->query('source'), ['images', 'avatars', 'pdf', 'html', 'books'], true) ? $request->query('source') : 'all';

        $inSource = fn (array $entry): bool => match ($source) {
            'images' => $entry['type'] === 'image',
            'avatars' => $entry['avatar'],
            'pdf' => $entry['type'] === 'pdf',
            'html' => $entry['type'] === 'html',
            'books' => $entry['book'],
            default => true,
        };

        $imageTypes = $entries->where('type', 'image')->countBy('extension')->all();
        $page = LengthAwarePaginator::resolveCurrentPage();
        $shown = $entries->filter($inSource)->sortByDesc('at')->values();

        return view('admin.media.index', [
            'mediaItems' => new LengthAwarePaginator($shown->forPage($page, 24)->values(), $shown->count(), 24, $page, ['path' => $request->url(), 'query' => $request->query()]),
            'source' => $source,
            'counts' => [
                'all' => $entries->count(),
                'images' => $entries->where('type', 'image')->count(),
                'avatars' => $entries->where('avatar', true)->count(),
                'pdf' => $entries->where('type', 'pdf')->count(),
                'html' => $entries->where('type', 'html')->count(),
                'books' => $entries->where('book', true)->count(),
            ],
            'stats' => [
                'size' => (int) $entries->sum('size'),
                'imageTypes' => $imageTypes,
                'videos' => LearningVideo::query()->whereNotNull('youtube_url')->where('youtube_url', '!=', '')->count(),
            ],
            'activeProvider' => $storage->activeProvider(),
        ]);
    }

    /**
     * Every uploaded file on the site: images, profile pictures and the
     * book library files, each with its type so the page can count and
     * filter them.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function entries(Request $request): Collection
    {
        $extensionOf = fn (string $name): string => match ($extension = strtolower(pathinfo($name, PATHINFO_EXTENSION))) {
            'jpeg' => 'jpg',
            'htm' => 'html',
            default => $extension,
        };
        $typeOf = fn (string $extension): string => match (true) {
            in_array($extension, ['jpg', 'png', 'webp', 'gif'], true) => 'image',
            $extension === 'pdf' => 'pdf',
            $extension === 'html' => 'html',
            default => 'other',
        };

        $entries = Media::query()->get()->map(function (Media $item) use ($extensionOf, $typeOf): array {
            $extension = $item->mime_type ? ($extensionOf('x.'.str_replace('image/', '', $item->mime_type))) : $extensionOf((string) $item->original_name);

            return [
                'at' => $item->created_at,
                'url' => $item->url,
                'name' => $item->original_name,
                'label' => $item->collection === 'avatars' ? 'প্রোফাইল ছবি' : 'ছবি',
                'badge' => $item->provider,
                'size' => (int) $item->size,
                'delete' => route('admin.media.destroy', $item),
                'image' => true,
                'extension' => $extension,
                'type' => $typeOf($extension) === 'other' ? 'image' : $typeOf($extension),
                'avatar' => $item->collection === 'avatars',
                'book' => false,
            ];
        });

        if ($request->user()->can('books.manage')) {
            $entries = $entries->concat(BookFile::query()->get()->map(function (BookFile $file) use ($extensionOf, $typeOf): array {
                $extension = $extensionOf($file->name);
                $type = $typeOf($extension);

                return [
                    'at' => $file->created_at,
                    'url' => $file->url,
                    'name' => $file->name,
                    'label' => BookFile::Kinds[$file->kind]['label'] ?? $file->kind,
                    'badge' => 'book',
                    'size' => (int) $file->size,
                    'delete' => route('admin.book-files.destroy', $file),
                    'image' => $type === 'image' && $file->url !== null,
                    'extension' => $extension,
                    'type' => $type,
                    'avatar' => false,
                    'book' => true,
                ];
            }));
        }

        return $entries->values();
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
