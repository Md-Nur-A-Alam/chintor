<?php

use Cse\Models\Document;
use Cse\Models\Lesson;
use Cse\Models\Material;
use Cse\Models\Question;
use Cse\Models\Topic;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Lesson::create(['subject' => 'os', 'slug' => 'kernel', 'title' => 'Kernel', 'position' => 0]);
    Topic::create(['slug' => 'operating-system', 'name' => 'Operating System', 'weight' => 3]);

    Document::create(['key' => 'planner', 'data' => [
        'title' => 'Written-test planner', 'start' => '2026-12-12', 'end' => '2026-12-20', 'types' => [],
        'subjects' => [[
            'id' => 'os', 'title' => 'Operating System', 'days' => 1, 'start' => '2026-12-12', 'end' => '2026-12-12',
            'dayList' => [['n' => 1, 'date' => '2026-12-12', 'label' => 'Basics']],
            'topics' => [[
                'id' => 'os/kernel', 'title' => 'Kernel topic', 'cover' => 'modes', 'level' => 1, 'day' => 1,
                'links' => [
                    ['label' => 'Lecture: Kernel', 'href' => '/learn/os/kernel', 'kind' => 'lecture'],
                    ['label' => 'Lecture: Missing', 'href' => '/learn/os/missing', 'kind' => 'lecture'],
                    ['label' => 'MCQ bank', 'href' => '/bank/qbank?topic=operating-system', 'kind' => 'mcq'],
                    ['label' => 'Dynamic notes', 'href' => '/dynamic/os', 'kind' => 'note'],
                ],
                'questions' => [['id' => 'q1', 'type' => 'w', 'q' => 'What is a kernel?']],
            ]],
        ]],
    ]]);

    Document::create(['key' => 'topic-list', 'data' => ['title' => 'Topics', 'subjects' => [
        ['id' => 'os', 'name' => 'Operating Systems', 'weight' => 3, 'why' => 'Always asked.', 'topics' => [['t' => 'Deadlocks', 'p' => 1, 'k' => ['t', 'm'], 's' => ['N'], 'a' => ['Four conditions']]]],
    ]]]);

    Document::create(['key' => 'notes', 'data' => ['dld' => ['id' => 'dld', 'title' => 'Digital Logic', 'toc' => [['title' => 'Logic gates', 'id' => 'logic-gates', 'page' => 410]], 'pages' => [['page' => 410, 'md' => "## Logic gates\n\nAND, OR, NOT."]]]]]);
    Document::create(['key' => 'prep-lecturer', 'data' => ['title' => 'Lecturer map', 'howToUse' => 'Read it', 'segments' => [['id' => 'p', 'name' => 'Programming', 'subjects' => [['id' => 'c', 'name' => 'Structured C', 'priority' => 'high', 'topics' => [['name' => 'Pointers', 'atoms' => ['arrays'], 'questions' => [['q' => 'Swap with XOR?', 'type' => 'viva']]]]]]]]]]);
    Material::create(['folder' => 'os', 'folder_name' => 'Operating System', 'folder_name_bn' => 'অপারেটিং সিস্টেম', 'title' => 'OS notes', 'file_name' => 'OS.pdf', 'bytes' => 1048576, 'added_on' => '2026-12-09', 'source' => 'Lecture notes']);
});

it('shows the roadmap with practice results per subject', function () {
    $this->travelTo('2026-12-12 10:00');
    $question = Question::create(['topic_slug' => 'operating-system', 'kind' => 'curated', 'level' => 1, 'question' => 'Q?', 'options' => ['A', 'B'], 'answer' => 1]);
    $this->postJson('/cse/attempts', ['type' => 'bank', 'id' => $question->id, 'choice' => 1])->assertOk();
    $this->postJson('/cse/attempts', ['type' => 'bank', 'id' => $question->id, 'choice' => 0])->assertOk();

    $this->get('/cse/planner')->assertOk()
        ->assertSee('Day 1 of 1')
        ->assertSee('2 answered')
        ->assertSee('50% right')
        ->assertSee(route('cse.bank.practice', 'operating-system'));
});

it('shows the planner and a subject with only the links that exist on this site', function () {
    $this->get('/cse/planner')->assertOk()->assertSee('Operating System');

    $this->get('/cse/planner/os')
        ->assertOk()
        ->assertSee('Kernel topic')
        ->assertSee('What is a kernel?')
        ->assertSee(route('cse.learn.show', ['os', 'kernel']), false)
        ->assertSee(route('cse.bank.practice', 'operating-system'), false)
        ->assertDontSee('Lecture: Missing')
        ->assertDontSee('Dynamic notes');

    $this->get('/cse/planner/unknown')->assertNotFound();
});

it('shows the syllabus topics with a tick box per topic', function () {
    $this->get('/cse/topics')->assertOk()->assertSee('Operating Systems');
    $this->get('/cse/topics/os')->assertOk()->assertSee('Deadlocks')->assertSee('Four conditions');
});

it('shows a preparation map and rejects an unknown track', function () {
    $this->get('/cse/prep/lecturer')->assertOk()->assertSee('Structured C')->assertSee('Swap with XOR?');
    $this->get('/cse/prep/other')->assertNotFound();
});

it('shows lecture notes page by page', function () {
    $this->get('/cse/notes')->assertOk()->assertSee('Logic gates')->assertSee('AND, OR, NOT.');
    $this->get('/cse/notes/none')->assertNotFound();
});

it('lists study files and serves them only from private storage', function () {
    Storage::fake('local');
    Storage::disk('local')->put('cse/materials/os/OS.pdf', 'pdf-bytes');

    $this->get('/cse/materials')->assertOk()->assertSee('OS notes')->assertSee(route('cse.materials.file', ['os', 'OS.pdf']), false);
    $this->get('/cse/materials/os/OS.pdf')->assertOk();
    $this->get('/cse/materials/os/missing.pdf')->assertNotFound();
    $this->get('/cse/materials/os/..%2F..%2F.env')->assertNotFound();
});
