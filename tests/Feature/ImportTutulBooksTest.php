<?php

use App\Enums\BookFormat;
use App\Models\Book;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * The "Final books" folder layout the command reads, with tiny stand-in files.
 */
function fakeBookFolder(): string
{
    $root = sys_get_temp_dir().'/tutul-'.uniqid();

    foreach (range(1, 4) as $volume) {
        File::ensureDirectoryExists("{$root}/khondo- ({$volume})");
        File::ensureDirectoryExists("{$root}/Real e-Book style");
        file_put_contents("{$root}/khondo- ({$volume})/chintor-diary-vol{$volume}.pdf", '%PDF');
        file_put_contents("{$root}/Real e-Book style/chintor-realbook-vol{$volume}.html", '<html></html>');
    }

    return $root;
}

beforeEach(function () {
    Storage::fake('local');
});

test('the import adds four volumes and the set with the founder’s pricing', function () {
    $this->artisan('chintor:import-tutul-books', ['source' => fakeBookFolder()])->assertSuccessful();

    $volume1 = Book::firstWhere('slug', 'tutuler-onko-khata-1');
    $set = Book::with('bundleItems')->firstWhere('slug', 'tutuler-onko-khata-set');

    // 360 pages: print 2.2× / 2×, e-book 1.2× / 1×.
    expect([$volume1->regular_price, $volume1->discounted_price, $volume1->ebook_regular_price, $volume1->ebook_discounted_price])->toBe([792, 720, 432, 360])
        ->and($volume1->stock_quantity)->toBe(30)
        ->and($volume1->availableFormats())->toBe([BookFormat::Print, BookFormat::Ebook])
        ->and($volume1->authors->sole()->translate('name', 'bn'))->toBe('মো. নূর এ আলম')
        // 1088 pages: print 2.2× / 1.7×, e-book 1.2× / 0.7×.
        ->and([$set->regular_price, $set->discounted_price, $set->ebook_regular_price, $set->ebook_discounted_price])->toBe([2394, 1850, 1306, 762])
        ->and($set->bundleItems->pluck('slug')->all())->toBe(['tutuler-onko-khata-1', 'tutuler-onko-khata-2', 'tutuler-onko-khata-3', 'tutuler-onko-khata-4'])
        ->and($set->availableStock())->toBe(30);
});

test('running the import again keeps prices staff changed', function () {
    $folder = fakeBookFolder();
    $this->artisan('chintor:import-tutul-books', ['source' => $folder]);
    Book::firstWhere('slug', 'tutuler-onko-khata-2')->update(['discounted_price' => 450]);

    $this->artisan('chintor:import-tutul-books', ['source' => $folder])->assertSuccessful();

    expect(Book::where('slug', 'like', 'tutuler-onko-khata-%')->count())->toBe(5)
        ->and(Book::firstWhere('slug', 'tutuler-onko-khata-2')->discounted_price)->toBe(450);
});
