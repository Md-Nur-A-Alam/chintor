<?php

use Cse\Models\Application;
use Cse\Models\Event;
use Cse\Models\Job;
use Cse\Models\Material;
use Cse\Models\Question;
use Cse\Models\Topic;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Topic::create(['slug' => 'dsa', 'name' => 'Data structures', 'name_bn' => 'ডেটা স্ট্রাকচার', 'weight' => 3]);
});

it('uploads PDFs into a new private folder', function () {
    Storage::fake('local');

    $this->post('/cse/panel/materials', [
        'files' => [UploadedFile::fake()->create('Graph Notes.pdf', 120, 'application/pdf')],
        'folder_new' => 'Algorithms',
        'title' => 'Graph notes',
    ])->assertRedirect();

    $material = Material::sole();
    expect($material->folder)->toBe('algorithms')
        ->and($material->title)->toBe('Graph notes')
        ->and($material->file_name)->toBe('graph-notes.pdf');
    Storage::disk('local')->assertExists('cse/materials/algorithms/graph-notes.pdf');

    $this->get('/cse/panel/materials')->assertOk()->assertSee('Graph notes');
});

it('refuses files that are not PDFs', function () {
    Storage::fake('local');

    $this->post('/cse/panel/materials', ['files' => [UploadedFile::fake()->create('virus.exe', 10)], 'folder_new' => 'X'])
        ->assertSessionHasErrors('files.0');

    expect(Material::count())->toBe(0);
});

it('previews a JSON import with good, duplicate and rejected rows', function () {
    Question::create(['topic_slug' => 'dsa', 'kind' => 'curated', 'level' => 1, 'question' => 'Which is LIFO?', 'options' => ['Queue', 'Stack'], 'answer' => 1]);

    $json = json_encode([
        ['topic' => 'Data structures', 'question' => 'Which is FIFO?', 'options' => ['Queue', 'Stack'], 'answer' => 'A'],
        ['topic' => 'dsa', 'question' => 'which is  LIFO?', 'options' => ['Queue', 'Stack'], 'answer' => 1],
        ['topic' => 'networks', 'question' => 'Port of HTTP?', 'options' => ['80', '21'], 'answer' => 'Z'],
    ]);

    $this->post('/cse/panel/questions/preview', ['json' => $json])
        ->assertOk()
        ->assertSee('1 to add')
        ->assertSee('1 duplicates')
        ->assertSee('1 with errors')
        ->assertSee('Unknown topic');

    expect(Question::count())->toBe(1);
});

it('saves only the good questions and can create new topics', function () {
    $json = json_encode(['defaults' => ['exam' => 'JU 2025', 'year' => '2025'], 'questions' => [
        ['topic' => 'ডেটা স্ট্রাকচার', 'question' => 'Which is FIFO?', 'options' => ['Queue', 'Stack'], 'answer' => 'Queue'],
        ['topic' => 'networks', 'question' => 'Port of HTTP?', 'options' => ['80', '21'], 'answer' => 0],
        ['question' => 'No options'],
    ]]);

    $this->post('/cse/panel/questions/import', ['json' => $json, 'create_topics' => '1'])
        ->assertRedirect('/cse/panel/questions')
        ->assertSessionHas('status', '2 questions added.');

    $fifo = Question::where('question', 'Which is FIFO?')->sole();
    expect($fifo->topic_slug)->toBe('dsa')
        ->and($fifo->answer)->toBe(0)
        ->and($fifo->kind)->toBe('past')
        ->and($fifo->exam)->toBe('JU 2025')
        ->and(Topic::where('slug', 'networks')->exists())->toBeTrue();
});

it('reports broken JSON without saving', function () {
    $this->from('/cse/panel/questions')->post('/cse/panel/questions/preview', ['json' => '{not json'])
        ->assertRedirect('/cse/panel/questions')
        ->assertSessionHasErrors('json');
});

it('edits a question and rejects an answer outside the options', function () {
    $question = Question::create(['topic_slug' => 'dsa', 'kind' => 'curated', 'level' => 1, 'question' => 'Which is LIFO?', 'options' => ['Queue', 'Stack'], 'answer' => 1]);
    $fields = ['topic_slug' => 'dsa', 'kind' => 'curated', 'level' => 2, 'question' => 'Which one is LIFO?', 'options' => ['Queue', 'Stack', 'Heap']];

    $this->get("/cse/panel/questions/{$question->id}/edit")->assertOk()->assertSee('Which is LIFO?');

    $this->put("/cse/panel/questions/{$question->id}", $fields + ['answer' => 5])->assertSessionHasErrors('answer');
    $this->put("/cse/panel/questions/{$question->id}", $fields + ['answer' => 1])->assertSessionHasNoErrors();

    expect($question->fresh())->question->toBe('Which one is LIFO?')->options->toHaveCount(3)->level->toBe(2);
});

it('keeps own dates and shows the next one on the dashboard', function () {
    $this->post('/cse/panel/events', ['title' => 'Written exam', 'university' => 'JU', 'kind' => 'exam', 'date' => today()->addDays(3)->toDateString(), 'time' => '10:00'])
        ->assertRedirect('/cse/panel/events');

    $event = Event::sole();
    $this->get('/cse/panel/events')->assertOk()->assertSee('Written exam');
    $this->get('/cse')->assertOk()->assertSee('JU: Written exam');

    $this->put("/cse/panel/events/{$event->id}", ['title' => 'Viva board', 'kind' => 'viva', 'date' => today()->addDays(5)->toDateString()])->assertRedirect();
    expect($event->fresh()->kind)->toBe('viva');

    $this->delete("/cse/panel/events/{$event->id}")->assertRedirect();
    expect(Event::count())->toBe(0);
});

it('adds, edits and removes a lecturer post', function () {
    $this->post('/cse/panel/jobs', [
        'university' => 'Example University', 'title' => 'Lecturer, CSE', 'relevance' => 'cse',
        'deadline' => today()->addWeek()->toDateString(), 'requirements' => "- CGPA 3.5\n\n• Good English",
        'url' => 'https://example.edu/circular', 'source' => 'University website',
    ])->assertRedirect('/cse/panel/jobs');

    $job = Job::where('university', 'Example University')->sole();
    expect($job->requirements)->toBe(['CGPA 3.5', 'Good English'])->and($job->slug)->not->toBeEmpty();
    $this->get('/cse/jobs')->assertOk()->assertSee('Lecturer, CSE');

    $this->put(route('cse.panel.jobs.update', $job), ['university' => 'Example University', 'title' => 'Lecturer (CSE)', 'relevance' => 'cse'])->assertRedirect();
    expect($job->fresh()->title)->toBe('Lecturer (CSE)');

    $this->delete(route('cse.panel.jobs.destroy', $job))->assertRedirect();
    expect(Job::whereKey($job->id)->exists())->toBeFalse();
});

it('tracks an application from an open post through its stages', function () {
    $job = Job::factory()->create(['university' => 'Example University', 'title' => 'Lecturer', 'deadline' => today()->addDays(10)]);

    $this->post('/cse/applications', ['job_id' => $job->id])->assertRedirect('/cse/applications');

    $application = Application::sole();
    expect($application->stage)->toBe('planned')
        ->and($application->post)->toBe('Lecturer')
        ->and($application->next_date->toDateString())->toBe($job->deadline->toDateString());

    $this->put("/cse/applications/{$application->id}", ['stage' => 'applied', 'checklist_sent' => '1', 'checklist' => ['cv', 'photo']])->assertRedirect();
    $application->refresh();
    expect($application->stage)->toBe('applied')
        ->and($application->applied_on->isToday())->toBeTrue()
        ->and($application->checklistDone())->toBe(2);

    $this->put("/cse/applications/{$application->id}", ['checklist_sent' => '1'])->assertRedirect();
    expect($application->fresh()->checklist)->toBe([]);

    $this->get('/cse/applications')->assertOk()->assertSee('Example University');
});

it('shows every panel page', function (string $url) {
    $this->get($url)->assertOk();
})->with(['/cse/panel/questions', '/cse/panel/materials', '/cse/panel/events', '/cse/panel/jobs', '/cse/applications']);
