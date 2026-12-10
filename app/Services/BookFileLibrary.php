<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

/**
 * Stores bulk-uploaded book files (from several selected files or from one
 * ZIP) and links them to books. Names are matched ignoring case and edge
 * spaces; uploading the same name again replaces the stored file in place,
 * so an existing link to a book keeps working.
 */
class BookFileLibrary
{
    public const MAX_ZIP_ENTRIES = 300;

    /**
     * @param  list<UploadedFile>  $files
     * @return array{stored: list<string>, skipped: list<string>}
     */
    public function storeUploads(string $kind, array $files): array
    {
        $result = ['stored' => [], 'skipped' => []];

        foreach ($files as $file) {
            if (strtolower($file->getClientOriginalExtension()) === 'zip') {
                $this->storeZip($kind, $file, $result);

                continue;
            }

            $this->storeOne($kind, basename($file->getClientOriginalName()), $file->getRealPath(), (int) $file->getSize(), $result);
        }

        return $result;
    }

    /**
     * @param  array{stored: list<string>, skipped: list<string>}  $result
     */
    private function storeZip(string $kind, UploadedFile $file, array &$result): void
    {
        $zip = new ZipArchive;

        if ($zip->open($file->getRealPath()) !== true) {
            $result['skipped'][] = $file->getClientOriginalName().' (ZIP খোলা যায়নি)';

            return;
        }

        for ($index = 0; $index < min($zip->numFiles, self::MAX_ZIP_ENTRIES); $index++) {
            $stat = $zip->statIndex($index);
            $name = basename(str_replace('\\', '/', (string) ($stat['name'] ?? '')));

            if ($name === '' || str_ends_with((string) $stat['name'], '/') || str_starts_with($name, '.') || str_contains((string) $stat['name'], '__MACOSX')) {
                continue;
            }

            $temp = tempnam(sys_get_temp_dir(), 'bookzip');
            $stream = $zip->getStream((string) $stat['name']);

            if ($stream === false) {
                $result['skipped'][] = $name.' (পড়া যায়নি)';

                continue;
            }

            file_put_contents($temp, $stream);
            fclose($stream);
            $this->storeOne($kind, $name, $temp, (int) filesize($temp), $result);
            @unlink($temp);
        }

        if ($zip->numFiles > self::MAX_ZIP_ENTRIES) {
            $result['skipped'][] = 'ZIP-এর প্রথম '.self::MAX_ZIP_ENTRIES.'টির পরের ফাইল নেওয়া হয়নি';
        }

        $zip->close();
    }

    /**
     * @param  array{stored: list<string>, skipped: list<string>}  $result
     */
    private function storeOne(string $kind, string $name, string $source, int $size, array &$result): void
    {
        $rules = BookFile::Kinds[$kind];
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        if (! in_array($extension, $rules['extensions'], true)) {
            $result['skipped'][] = "{$name} (এই ধরনের ফাইল নয়)";

            return;
        }

        if ($size > $rules['max_kb'] * 1024) {
            $result['skipped'][] = "{$name} (বেশি বড়, সর্বোচ্চ ".intdiv($rules['max_kb'], 1024).' MB)';

            return;
        }

        $key = BookFile::keyFor($name);
        $existing = BookFile::query()->where('kind', $kind)->where('name_key', $key)->first();
        $path = $existing?->path ?? $rules['directory'].'/'.bin2hex(random_bytes(6)).'-'.preg_replace('/[^A-Za-z0-9._-]+/', '_', $name);
        $disk = Storage::disk($rules['disk']);

        $stream = fopen($source, 'r');
        $disk->put($path, $stream);
        is_resource($stream) && fclose($stream);

        BookFile::updateOrCreate(
            ['kind' => $kind, 'name_key' => $key],
            ['name' => $name, 'disk' => $rules['disk'], 'path' => $path, 'url' => $rules['disk'] === 'uploads' ? $disk->url($path) : null, 'size' => $size],
        );

        $result['stored'][] = $name;
    }

    public function findByName(string $kind, string $name): ?BookFile
    {
        return BookFile::query()->where('kind', $kind)->where('name_key', BookFile::keyFor($name))->first();
    }

    /**
     * Point the book at the library file and mark the file as used.
     * Whatever file the book used from the library before is freed.
     */
    public function link(Book $book, BookFile $file): void
    {
        if ($file->kind === BookFile::Sample) {
            $file->update(['book_id' => $book->id]);
            $book->update(['sample_pages' => array_slice(array_values(array_unique([...($book->sample_pages ?? []), $file->url])), 0, 10)]);

            return;
        }

        $column = match ($file->kind) {
            BookFile::Cover => 'cover_url',
            BookFile::Pdf => 'ebook_pdf_path',
            BookFile::Preview => 'preview_pdf_path',
            default => 'ebook_reader_path',
        };

        BookFile::query()->where('book_id', $book->id)->where('kind', $file->kind)->whereKeyNot($file->id)->update(['book_id' => null]);

        $file->update(['book_id' => $book->id]);
        $book->update([$column => $file->kind === BookFile::Cover ? $file->url : $file->path]);
    }

    public function isLibraryPath(?string $path): bool
    {
        return $path !== null && BookFile::query()->where('path', $path)->exists();
    }
}
