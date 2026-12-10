<?php

namespace App\Services\Media;

use App\Models\Book;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Where an uploaded image is in use. When a file leaves the media library
 * every place that pointed to it (payment QR codes, covers, photos,
 * avatars, preview pages) is cleared, so the website never shows a broken
 * picture or keeps advertising a file that no longer exists.
 */
class MediaUsage
{
    /**
     * Column names that hold a single image URL.
     *
     * @var list<string>
     */
    private const URL_COLUMNS = ['image_url', 'photo_url', 'avatar_url', 'qr_code_url', 'thumbnail_url', 'cover_url', 'explanation_image_url'];

    /**
     * Remove the URL from every place that uses it.
     *
     * @return int How many places were cleared.
     */
    public function clear(string $url): int
    {
        $cleared = 0;

        foreach (Schema::getTables() as $table) {
            $name = $table['name'];

            foreach (array_intersect(self::URL_COLUMNS, Schema::getColumnListing($name)) as $column) {
                try {
                    $cleared += DB::table($name)->where($column, $url)->update([$column => null]);
                } catch (Throwable) {
                    // A column that cannot be empty keeps its value; nothing else to do here.
                }
            }
        }

        Book::withTrashed()->where('sample_pages', 'like', '%'.str_replace('/', '\\/', $url).'%')->orWhere('sample_pages', 'like', '%'.$url.'%')->get()
            ->each(function (Book $book) use ($url, &$cleared): void {
                $pages = array_values(array_filter($book->sample_pages ?? [], fn (string $page): bool => $page !== $url));

                if (count($pages) !== count($book->sample_pages ?? [])) {
                    $book->update(['sample_pages' => $pages]);
                    $cleared++;
                }
            });

        return $cleared;
    }
}
