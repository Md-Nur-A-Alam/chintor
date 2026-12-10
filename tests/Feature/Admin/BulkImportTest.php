<?php

use App\Enums\BookFormat;
use App\Models\Book;
use App\Models\BookFile;
use App\Models\LearningTopic;
use App\Models\LearningVideo;
use App\Models\Media;
use App\Models\PaymentAccount;
use App\Models\Question;
use App\Models\Role;
use App\Models\User;
use App\Services\BookFileLibrary;
use App\Services\CodeUpdater;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed([RoleSeeder::class, PermissionSeeder::class]);

    $this->admin = User::factory()->withRole(Role::SuperAdmin)->create();
    $this->subject = LearningTopic::factory()->create(['slug' => 'maths', 'name' => ['bn' => 'গণিত', 'en' => 'Maths']]);
    $this->topic = LearningTopic::factory()->create(['parent_id' => $this->subject->id, 'slug' => 'geometry', 'name' => ['bn' => 'জ্যামিতি', 'en' => 'Geometry']]);
});

function jsonUpload(array $rows): UploadedFile
{
    return UploadedFile::fake()->createWithContent('rows.json', json_encode($rows, JSON_UNESCAPED_UNICODE));
}

function videoRow(array $overrides = []): array
{
    return [...['title_bn' => 'ভিডিও', 'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'subject' => 'গণিত', 'topic' => 'geometry'], ...$overrides];
}

test('good video rows are saved while bad and duplicate rows are listed with the reason', function () {
    LearningVideo::factory()->create(['youtube_url' => 'https://youtu.be/aaaaaaaaaaa', 'subject_id' => $this->subject->id]);

    $response = $this->actingAs($this->admin)->post('/admin/bulk-import/videos', ['file' => jsonUpload([
        videoRow(),
        videoRow(['youtube_url' => 'https://youtu.be/dQw4w9WgXcQ']),
        videoRow(['youtube_url' => 'https://www.youtube.com/shorts/aaaaaaaaaaa']),
        videoRow(['youtube_url' => 'https://example.com/x']),
        videoRow(['youtube_url' => 'https://youtu.be/bbbbbbbbbbb', 'subject' => 'অজানা']),
        videoRow(['youtube_url' => 'https://youtu.be/ccccccccccc', 'topic' => 'নেই']),
    ])])->assertOk();

    expect(LearningVideo::count())->toBe(2)
        ->and(LearningVideo::where('youtube_url', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ')->first()->topic_id)->toBe($this->topic->id);

    $response->assertSee('যোগ হয়েছে: 1', false)->assertSee('ডুপ্লিকেট: 2', false)->assertSee('ভুল: 3', false)
        ->assertSee('সঠিক YouTube লিংক নয়')->assertSee('বিষয় “অজানা” পাওয়া যায়নি');
});

test('a dry run saves nothing but still reports duplicates inside the file', function () {
    $this->actingAs($this->admin)->post('/admin/bulk-import/videos', ['dry_run' => '1', 'file' => jsonUpload([videoRow(), videoRow()])])
        ->assertSee('ঠিক আছে: 1', false)->assertSee('ডুপ্লিকেট: 1', false);

    expect(LearningVideo::count())->toBe(0);
});

test('questions are saved with the right answer and duplicates are caught ignoring spacing and punctuation', function () {
    Question::factory()->create(['body' => 'দুই আর দুই কত?', 'subject_id' => $this->subject->id]);

    $row = ['subject' => 'maths', 'topic' => '', 'question' => 'তিন যোগ তিন কত?', 'option_1' => '৫', 'option_2' => '', 'option_3' => '৬', 'option_4' => '', 'option_5' => '', 'correct' => 'C'];

    $this->actingAs($this->admin)->post('/admin/bulk-import/questions', ['file' => jsonUpload([
        $row,
        [...$row, 'question' => 'দুই  আর দুই কত'],
        [...$row, 'question' => 'আরেকটি', 'correct' => '2'],
        [...$row, 'question' => 'আরও একটি', 'option_3' => '', 'correct' => '3'],
    ])])->assertOk()->assertSee('যোগ হয়েছে: 1', false)->assertSee('ডুপ্লিকেট: 1', false)->assertSee('ভুল: 2', false);

    $saved = Question::where('body', 'তিন যোগ তিন কত?')->first();

    expect($saved->options)->toBe(['৫', '৬'])->and($saved->correct_option)->toBe(1);
});

test('a file with a missing column or the wrong type is refused as a whole', function () {
    $this->actingAs($this->admin)->post('/admin/bulk-import/videos', ['file' => jsonUpload([['title_bn' => 'শুধু নাম']])])
        ->assertOk()->assertSee('ফাইলে এই কলাম নেই');

    $this->actingAs($this->admin)->post('/admin/bulk-import/videos', ['file' => UploadedFile::fake()->create('rows.pdf', 5)])
        ->assertSessionHasErrors('file');
});

test('sample files download and can be uploaded back', function () {
    $json = $this->actingAs($this->admin)->get('/admin/bulk-import/videos/sample.json')->assertOk();
    expect(json_decode($json->getContent(), true)[0])->toHaveKeys(['title_bn', 'youtube_url', 'subject']);

    $xlsx = $this->actingAs($this->admin)->get('/admin/bulk-import/questions/sample.xlsx')->assertOk();
    $path = $xlsx->baseResponse->getFile()->getPathname();
    $upload = new UploadedFile($path, 'questions-sample.xlsx', null, null, true);

    $this->actingAs($this->admin)->post('/admin/bulk-import/questions', ['dry_run' => '1', 'file' => $upload])
        ->assertOk()->assertSee('ঠিক আছে: 1', false)->assertSee('ভুল: 0', false);
});

test('only staff who manage learning can use bulk import', function () {
    $this->actingAs(User::factory()->create())->get('/admin/bulk-import/videos')->assertForbidden();
    $this->actingAs($this->admin)->get('/admin/bulk-import/unknown')->assertNotFound();
    $this->actingAs($this->admin)->get('/admin/bulk-import/videos')->assertOk()->assertSee('নমুনা');
});

function bookRow(array $overrides = []): array
{
    return [...['slug' => 'new-book', 'title_bn' => 'নতুন বই', 'sale_formats' => 'both', 'regular_price' => '400', 'ebook_regular_price' => '200', 'cover_file' => '', 'pdf_file' => '', 'html_file' => ''], ...$overrides];
}

test('book files upload one by one or from a zip, and wrong types are skipped', function () {
    Storage::fake('uploads');
    Storage::fake('local');

    $zipPath = tempnam(sys_get_temp_dir(), 'z');
    $zip = new ZipArchive;
    $zip->open($zipPath, ZipArchive::OVERWRITE);
    $zip->addFromString('covers/Vol-1.JPG', 'img');
    $zip->addFromString('covers/notes.txt', 'x');
    $zip->addFromString('__MACOSX/covers/._Vol-1.JPG', 'x');
    $zip->close();

    $this->actingAs($this->admin)->post('/admin/book-files', ['kind' => 'cover', 'files' => [new UploadedFile($zipPath, 'covers.zip', null, null, true)]])
        ->assertSessionHas('status')->assertSessionHas('skipped');

    $this->actingAs($this->admin)->post('/admin/book-files', ['kind' => 'pdf', 'files' => [UploadedFile::fake()->create('Vol-1.pdf', 20, 'application/pdf')]])
        ->assertSessionHas('status');

    expect(BookFile::count())->toBe(2)
        ->and(BookFile::where('kind', 'cover')->first()->name_key)->toBe('vol-1.jpg');
});

test('bulk books link files by exact name, warn about missing ones and let staff link by hand', function () {
    Storage::fake('uploads');
    Storage::fake('local');

    $this->actingAs($this->admin)->post('/admin/book-files', ['kind' => 'pdf', 'files' => [UploadedFile::fake()->create('Vol-1.pdf', 20, 'application/pdf'), UploadedFile::fake()->create('spare.pdf', 20, 'application/pdf')]]);
    $this->actingAs($this->admin)->post('/admin/book-files', ['kind' => 'cover', 'files' => [UploadedFile::fake()->create('vol-1.jpg', 10, 'image/jpeg')]]);

    $response = $this->actingAs($this->admin)->post('/admin/bulk-import/books', ['file' => jsonUpload([
        bookRow(['slug' => 'vol-1', 'title_bn' => 'খণ্ড ১', 'pdf_file' => 'vol-1.PDF', 'cover_file' => 'vol-1.jpg', 'html_file' => 'missing.html', 'authors' => 'নূর, রহিম']),
        bookRow(['slug' => 'vol-1', 'title_bn' => 'অন্য নাম']),
        bookRow(['slug' => 'vol-3', 'title_bn' => 'খণ্ড ১']),
        bookRow(['slug' => 'vol-4', 'title_bn' => 'দাম নেই', 'regular_price' => '']),
        bookRow(['slug' => 'vol-5', 'title_bn' => 'খণ্ড ৫', 'pdf_file' => 'vol-1.pdf']),
    ])])->assertOk();

    $response->assertSee('যোগ হয়েছে: 2', false)->assertSee('ডুপ্লিকেট: 2', false)->assertSee('ভুল: 1', false)
        ->assertSee('“missing.html” নামের ফাইল লাইব্রেরিতে নেই')->assertSee('অন্য বইয়ে ব্যবহৃত');

    $book = Book::where('slug', 'vol-1')->first();
    $pdf = BookFile::where('name_key', 'vol-1.pdf')->first();

    expect($book->ebook_pdf_path)->toBe($pdf->path)->and($book->cover_url)->not->toBeNull()
        ->and($pdf->book_id)->toBe($book->id)->and($book->authors)->toHaveCount(2)
        ->and(Book::where('slug', 'vol-5')->first()->ebook_pdf_path)->toBeNull();

    $spare = BookFile::where('name_key', 'spare.pdf')->first();
    $other = Book::where('slug', 'vol-5')->first();

    $this->actingAs($this->admin)->put("/admin/books/{$other->slug}", [
        'slug' => 'vol-5', 'title' => ['bn' => 'খণ্ড ৫'], 'sale_formats' => 'both', 'regular_price' => 400, 'ebook_regular_price' => 200,
        'status' => 'draft', 'library_pdf_id' => $spare->id,
    ])->assertSessionHasNoErrors();

    expect($other->fresh()->ebook_pdf_path)->toBe($spare->path)->and($spare->fresh()->book_id)->toBe($other->id);

    $this->actingAs($this->admin)->put("/admin/books/{$other->slug}", [
        'slug' => 'vol-5', 'title' => ['bn' => 'খণ্ড ৫'], 'sale_formats' => 'both', 'regular_price' => 400, 'ebook_regular_price' => 200,
        'status' => 'draft', 'library_pdf_id' => $pdf->id,
    ])->assertSessionHasErrors('library_pdf_id');
});

test('a video can have its own thumbnail and falls back to the YouTube one', function () {
    $this->actingAs($this->admin)->post('/admin/bulk-import/videos', ['file' => jsonUpload([
        videoRow(['thumbnail_url' => 'https://example.com/t.jpg']),
        videoRow(['youtube_url' => 'https://youtu.be/bbbbbbbbbbb', 'thumbnail_url' => 'nope']),
        videoRow(['youtube_url' => 'https://youtu.be/ccccccccccc']),
    ])])->assertSee('যোগ হয়েছে: 2', false)->assertSee('ভুল: 1', false);

    $own = LearningVideo::where('youtube_url', 'like', '%dQw4w9WgXcQ')->first();
    $plain = LearningVideo::where('youtube_url', 'https://youtu.be/ccccccccccc')->first();

    $this->get('/learn')->assertOk()->assertSee('https://example.com/t.jpg', false)->assertSee('i.ytimg.com/vi/ccccccccccc', false);
    expect($own->thumbnail_url)->toBe('https://example.com/t.jpg')->and($plain->thumbnail_url)->toBeNull();
});

test('a thumbnail can be uploaded from the video form', function () {
    Storage::fake('uploads');

    $this->actingAs($this->admin)->post('/admin/learning-videos', [
        'title' => ['bn' => 'থাম্বনেইল সহ'], 'youtube_url' => 'https://youtu.be/dddddddddd1', 'subject_id' => $this->subject->id, 'is_published' => '1',
        'thumbnail_file' => UploadedFile::fake()->create('t.jpg', 20, 'image/jpeg'),
    ])->assertSessionHasNoErrors();

    expect(LearningVideo::sole()->thumbnail_url)->not->toBeNull();
});

test('bulk books can set when a discount runs, and reject a bad or reversed time', function () {
    $this->actingAs($this->admin)->post('/admin/bulk-import/books', ['file' => jsonUpload([
        bookRow(['slug' => 'sale-1', 'title_bn' => 'ছাড়ের বই', 'discounted_price' => '300', 'discount_ends_at' => '2099-12-31 23:59']),
        bookRow(['slug' => 'sale-2', 'title_bn' => 'উল্টো সময়', 'discounted_price' => '300', 'discount_starts_at' => '2099-12-31', 'discount_ends_at' => '2099-12-01']),
        bookRow(['slug' => 'sale-3', 'title_bn' => 'ভুল তারিখ', 'discounted_price' => '300', 'discount_ends_at' => 'কাল']),
    ])])->assertOk()->assertSee('যোগ হয়েছে: 1', false)->assertSee('ভুল: 2', false);

    $book = Book::where('slug', 'sale-1')->first();

    expect($book->discount_ends_at->year)->toBe(2099)->and($book->discountEndsAt(BookFormat::Print))->not->toBeNull()
        ->and(Book::where('slug', 'sale-2')->exists())->toBeFalse();
});

test('bulk books can fill the selling points, preview files and a set, and bring back deleted books', function () {
    Storage::fake('uploads');
    Storage::fake('local');

    $this->actingAs($this->admin)->post('/admin/book-files', ['kind' => 'sample', 'files' => [UploadedFile::fake()->create('p1.webp', 20, 'image/webp'), UploadedFile::fake()->create('p2.webp', 20, 'image/webp')]]);
    $this->actingAs($this->admin)->post('/admin/book-files', ['kind' => 'preview', 'files' => [UploadedFile::fake()->create('preview.pdf', 20, 'application/pdf')]]);

    $old = Book::factory()->create(['slug' => 'vol-1', 'title' => ['bn' => 'পুরোনো খণ্ড', 'en' => null]]);
    $old->delete();

    $base = ['sale_formats' => 'print', 'regular_price' => 500, 'ebook_regular_price' => '', 'status' => 'published'];

    $this->actingAs($this->admin)->post('/admin/bulk-import/books', ['file' => jsonUpload([
        [...$base, 'slug' => 'the-set', 'title_bn' => 'সেট', 'is_bundle' => 'yes', 'sort_order' => 1],
        [...$base, 'slug' => 'vol-1', 'title_bn' => 'খণ্ড ১', 'part_of' => 'the-set', 'sort_order' => 2,
            'highlights_bn' => ['প্রথম বিশেষত্ব', 'দ্বিতীয়'], 'learnings_bn' => 'একটি|দুটি', 'audience_bn' => ['৩য় শ্রেণি'],
            'sample_files' => ['p1.webp', 'p2.webp'], 'preview_pdf_file' => 'preview.pdf'],
    ])])->assertOk();

    $volume = Book::where('slug', 'vol-1')->first();
    $set = Book::where('slug', 'the-set')->first();

    expect($volume->id)->toBe($old->id)
        ->and($volume->translate('title', 'bn'))->toBe('খণ্ড ১')
        ->and($volume->highlights['bn'])->toBe(['প্রথম বিশেষত্ব', 'দ্বিতীয়'])
        ->and($volume->learnings['bn'])->toBe(['একটি', 'দুটি'])
        ->and($volume->audience['bn'])->toBe(['৩য় শ্রেণি'])
        ->and($volume->sample_pages)->toHaveCount(2)
        ->and($volume->previewPdfUrl())->not->toBeNull()
        ->and($set->is_bundle)->toBeTrue()
        ->and($set->bundleItems->pluck('id')->all())->toBe([$volume->id]);
});

test('library files can be deleted even when a book uses them, and the book list has a delete button', function () {
    Storage::fake('uploads');
    Storage::fake('local');

    $this->actingAs($this->admin)->post('/admin/book-files', ['kind' => 'cover', 'files' => [UploadedFile::fake()->create('vol-1.jpg', 20, 'image/jpeg')]]);
    $this->actingAs($this->admin)->post('/admin/book-files', ['kind' => 'sample', 'files' => [UploadedFile::fake()->create('p1.webp', 20, 'image/webp')]]);

    $book = Book::factory()->create();
    $cover = BookFile::where('kind', 'cover')->first();
    $sample = BookFile::where('kind', 'sample')->first();
    app(BookFileLibrary::class)->link($book, $cover);
    app(BookFileLibrary::class)->link($book, $sample);
    $book->delete();

    $this->actingAs($this->admin)->delete(route('admin.book-files.destroy', $cover))->assertSessionHas('status');
    expect(BookFile::count())->toBe(1)->and(Book::withTrashed()->find($book->id)->cover_url)->toBeNull();

    $this->actingAs($this->admin)->delete(route('admin.book-files.destroy-all'))->assertSessionHas('status');
    expect(BookFile::count())->toBe(0)->and(Book::withTrashed()->find($book->id)->sample_pages)->toBe([]);

    $live = Book::factory()->create();
    $this->actingAs($this->admin)->get(route('admin.books.index'))->assertSee(route('admin.books.destroy', $live), false);
    $this->actingAs($this->admin)->delete(route('admin.books.destroy', $live));
    expect(Book::find($live->id))->toBeNull();
});

test('the file library and media pages show counts by type and size', function () {
    Storage::fake('uploads');
    Storage::fake('local');

    $this->actingAs($this->admin)->post('/admin/book-files', ['kind' => 'sample', 'files' => [UploadedFile::fake()->create('a.webp', 20, 'image/webp'), UploadedFile::fake()->create('b.png', 20, 'image/png')]]);
    $this->actingAs($this->admin)->post('/admin/book-files', ['kind' => 'pdf', 'files' => [UploadedFile::fake()->create('c.pdf', 20, 'application/pdf')]]);

    $this->actingAs($this->admin)->get(route('admin.book-files.index'))->assertOk()
        ->assertSee('মোট ফাইল')->assertSee('WEBP: ১')->assertSee('PNG: ১')->assertSee('PDF: ১');
    $this->actingAs($this->admin)->get(route('admin.media.index'))->assertOk()->assertSee('মোট ফাইল');
});

test('the media page lists library files and profile pictures with source tabs', function () {
    Storage::fake('uploads');
    Storage::fake('local');

    $this->actingAs($this->admin)->post('/admin/book-files', ['kind' => 'cover', 'files' => [UploadedFile::fake()->create('cover-one.webp', 20, 'image/webp')]]);
    $this->actingAs($this->admin)->post('/admin/book-files', ['kind' => 'pdf', 'files' => [UploadedFile::fake()->create('book-one.pdf', 20, 'application/pdf')]]);
    Media::forceCreate(['provider' => 'local', 'path' => 'avatars/a.jpg', 'url' => '/uploads/avatars/a.jpg', 'original_name' => 'me.jpg', 'mime_type' => 'image/jpeg', 'size' => 1000, 'collection' => 'avatars']);

    $this->actingAs($this->admin)->get(route('admin.media.index'))->assertOk()
        ->assertSee('cover-one.webp')->assertSee('book-one.pdf')->assertSee('me.jpg')->assertSee('প্রাইভেট ফাইল');
    $this->actingAs($this->admin)->get(route('admin.media.index', ['source' => 'avatars']))->assertSee('me.jpg')->assertDontSee('cover-one.webp');
    $this->actingAs($this->admin)->get(route('admin.media.index', ['source' => 'books']))->assertSee('cover-one.webp')->assertDontSee('me.jpg');
});

test('the library stat squares filter the file list, including files not yet used', function () {
    Storage::fake('uploads');
    Storage::fake('local');

    $book = Book::factory()->create();
    $used = BookFile::create(['kind' => 'cover', 'name' => 'used-cover.webp', 'name_key' => 'used-cover.webp', 'disk' => 'uploads', 'path' => 'x/a.webp', 'size' => 10, 'book_id' => $book->id]);
    BookFile::create(['kind' => 'pdf', 'name' => 'loose-book.pdf', 'name_key' => 'loose-book.pdf', 'disk' => 'local', 'path' => 'x/b.pdf', 'size' => 10]);

    $this->actingAs($this->admin)->get(route('admin.book-files.index', ['unused' => 1]))->assertOk()
        ->assertSee('loose-book.pdf')->assertDontSee('used-cover.webp');
    $this->actingAs($this->admin)->get(route('admin.book-files.index', ['kind' => 'cover']))->assertSee('used-cover.webp')->assertDontSee('loose-book.pdf');
    expect($used->exists)->toBeTrue();
});

test('the book list switches a book between printed copy, e-book or both', function () {
    $book = Book::factory()->create(['sells_print' => true, 'sells_ebook' => false, 'ebook_regular_price' => 300]);

    $this->actingAs($this->admin)->get(route('admin.books.index'))->assertOk()->assertSee('হার্ড কপি')->assertSee('ই-বুক');

    $this->actingAs($this->admin)->patch(route('admin.books.formats', $book), ['sells_print' => 1, 'sells_ebook' => 1])->assertSessionHas('status');
    expect($book->refresh()->sells_print)->toBeTrue()->and($book->sells_ebook)->toBeTrue();

    $this->actingAs($this->admin)->patch(route('admin.books.formats', $book), ['sells_ebook' => 1]);
    expect($book->refresh()->sells_print)->toBeFalse()->and($book->sells_ebook)->toBeTrue();

    $this->actingAs($this->admin)->patch(route('admin.books.formats', $book))->assertSessionHasErrors('general');
    expect($book->refresh()->sells_ebook)->toBeTrue();

    $noPrice = Book::factory()->create(['sells_ebook' => false, 'ebook_regular_price' => null]);
    $this->actingAs($this->admin)->patch(route('admin.books.formats', $noPrice), ['sells_print' => 1, 'sells_ebook' => 1])->assertSessionHasErrors('general');
    expect($noPrice->refresh()->sells_ebook)->toBeFalse();
});

test('the update button pulls the new code and refreshes the cache', function () {
    $this->mock(CodeUpdater::class, fn ($mock) => $mock->shouldReceive('pull')->once()->andReturn(['ok' => true, 'message' => 'Already up to date.']));
    Artisan::shouldReceive('call')->with('optimize:clear')->once();
    Artisan::shouldReceive('call')->with('optimize')->once();
    Artisan::shouldReceive('call')->with('migrate:status', ['--pending' => true])->once();
    Artisan::shouldReceive('output')->once()->andReturn('INFO  No pending migrations.');

    $this->actingAs($this->admin)->post(route('admin.cache.refresh'))
        ->assertSessionHas('status', fn (string $status): bool => str_contains($status, 'Already up to date.') && ! str_contains($status, 'মাইগ্রেশন বাকি'));
});

test('the update button still refreshes the cache and warns when git or migrations need attention', function () {
    $this->mock(CodeUpdater::class, fn ($mock) => $mock->shouldReceive('pull')->once()->andReturn(['ok' => false, 'message' => 'exec বন্ধ']));
    Artisan::shouldReceive('call')->with('optimize:clear')->once();
    Artisan::shouldReceive('call')->with('optimize')->once();
    Artisan::shouldReceive('call')->with('migrate:status', ['--pending' => true])->once();
    Artisan::shouldReceive('output')->once()->andReturn('2026_12_11_000000_x ... Pending');

    $this->actingAs($this->admin)->post(route('admin.cache.refresh'))
        ->assertSessionHas('status', fn (string $status): bool => str_contains($status, 'নামানো যায়নি') && str_contains($status, 'মাইগ্রেশন বাকি'));
});

test('deleting a media image also clears it from the payment QR code that used it', function () {
    Storage::fake('uploads');

    $media = Media::forceCreate(['provider' => 'local', 'path' => 'images/qr.png', 'url' => '/uploads/images/qr.png', 'original_name' => 'qr.png', 'mime_type' => 'image/png', 'size' => 1000]);
    Storage::disk('uploads')->put('images/qr.png', 'x');
    $account = PaymentAccount::factory()->create(['qr_code_url' => '/uploads/images/qr.png']);
    $other = PaymentAccount::factory()->create(['qr_code_url' => '/uploads/images/other.png']);

    $this->actingAs($this->admin)->delete(route('admin.media.destroy', $media))->assertSessionHas('status');

    Storage::disk('uploads')->assertMissing('images/qr.png');
    expect($account->refresh()->qr_code_url)->toBeNull()->and($other->refresh()->qr_code_url)->toBe('/uploads/images/other.png');
});

test('the media page counts files by type', function () {
    Storage::fake('uploads');
    Media::forceCreate(['provider' => 'local', 'path' => 'a.webp', 'url' => '/a.webp', 'original_name' => 'a.webp', 'mime_type' => 'image/webp', 'size' => 1]);
    Media::forceCreate(['provider' => 'local', 'path' => 'b.jpg', 'url' => '/b.jpg', 'original_name' => 'b.jpg', 'mime_type' => 'image/jpeg', 'size' => 1]);
    BookFile::create(['kind' => 'pdf', 'name' => 'x.pdf', 'name_key' => 'x.pdf', 'disk' => 'local', 'path' => 'p/x.pdf', 'size' => 1]);

    $this->actingAs($this->admin)->get(route('admin.media.index'))->assertOk()->assertSee('WebP')->assertSee('HTML ই-বুক')->assertSee('মোট ফাইল');
});

test('deleting an ImgBB image tells staff it must be removed from ImgBB by hand', function () {
    $media = Media::forceCreate(['provider' => 'imgbb', 'path' => 'abc', 'url' => 'https://i.ibb.co/abc/qr.png', 'delete_url' => 'https://ibb.co/abc/hash', 'original_name' => 'qr.png', 'mime_type' => 'image/png', 'size' => 1000]);

    $this->actingAs($this->admin)->delete(route('admin.media.destroy', $media))
        ->assertSessionHas('status', fn (string $status): bool => str_contains($status, 'https://ibb.co/abc/hash'));
});
