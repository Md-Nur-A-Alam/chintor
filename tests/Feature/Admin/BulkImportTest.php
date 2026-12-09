<?php

use App\Models\LearningTopic;
use App\Models\LearningVideo;
use App\Models\Question;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;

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
