<?php

use Cse\Models\Job;
use Cse\Models\Lesson;
use Cse\Models\Material;
use Cse\Models\Question;
use Cse\Models\Topic;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Topic::create(['slug' => 'operating-system', 'name' => 'Operating system', 'weight' => 3]);
    $this->question = Question::create(['topic_slug' => 'operating-system', 'kind' => 'past', 'level' => 2, 'year' => '2024', 'question' => 'Which scheduling can cause **starvation**?', 'options' => ['RR', 'SJF'], 'answer' => 1]);
    Question::create(['topic_slug' => 'operating-system', 'kind' => 'curated', 'level' => 1, 'question' => 'What is a page fault?', 'options' => ['A', 'B'], 'answer' => 0]);
    Lesson::create(['subject' => 'os', 'slug' => 'scheduling', 'title' => 'CPU scheduling', 'lecture' => "## Basics\nShortest job first can lead to starvation of long jobs.", 'position' => 0]);
    Job::factory()->create(['university' => 'Example University', 'title' => 'Lecturer, CSE']);
});

it('finds questions, lessons and topics in one query', function () {
    $groups = collect($this->getJson('/cse/search?q=starvation')->assertOk()->json('groups'))->keyBy('key');

    expect($groups->keys()->all())->toBe(['lessons', 'questions'])
        ->and($groups['questions']['hits'][0]['title'])->toBe('Which scheduling can cause starvation?')
        ->and($groups['questions']['hits'][0]['url'])->toBe(route('cse.bank.practice', ['topic' => 'operating-system', 'question' => $this->question->id]))
        ->and($groups['lessons']['hits'][0]['detail'])->toContain('lead to starvation');

    $groups = collect($this->getJson('/cse/search?q=operating')->json('groups'))->keyBy('key');
    expect($groups['topics']['hits'][0]['detail'])->toBe('2 questions');

    $groups = collect($this->getJson('/cse/search?q=example')->json('groups'))->keyBy('key');
    expect($groups['jobs']['hits'][0]['title'])->toBe('Example University: Lecturer, CSE');
});

it('ignores terms that are too short and treats wildcards as text', function () {
    expect($this->getJson('/cse/search?q=a')->json('groups'))->toBe([])
        ->and($this->getJson('/cse/search?q=%25%25')->json('groups'))->toBe([]);
});

it('opens a searched question on its own', function () {
    $this->get(route('cse.bank.practice', ['topic' => 'operating-system', 'question' => $this->question->id]))
        ->assertOk()
        ->assertSee('Showing the question you searched for.')
        ->assertDontSee('What is a page fault?');
});

it('shows a PDF inside the site next to the other files of its folder', function () {
    Storage::fake('local');
    Storage::disk('local')->put('cse/materials/os/os.pdf', 'pdf-bytes');
    Material::create(['folder' => 'os', 'folder_name' => 'Operating System', 'title' => 'OS notes', 'file_name' => 'os.pdf', 'bytes' => 9]);
    Material::create(['folder' => 'os', 'folder_name' => 'Operating System', 'title' => 'Deadlock slides', 'file_name' => 'deadlock.pdf', 'bytes' => 9]);

    $this->get('/cse/materials/os/os.pdf/view')
        ->assertOk()
        ->assertSee('src="'.route('cse.materials.file', ['os', 'os.pdf']).'#view=FitH"', false)
        ->assertSee('Deadlock slides');

    expect(auth('cse')->user()->fresh()->last_study['kind'])->toBe('material');
    $this->get('/cse/materials/os/missing.pdf/view')->assertNotFound();
});

it('lists the subject lessons beside the lesson', function () {
    Lesson::create(['subject' => 'os', 'slug' => 'deadlock', 'title' => 'Deadlock', 'position' => 1]);

    $this->get('/cse/learn/os/scheduling')->assertOk()->assertSee('Lesson 1 of 2')->assertSee('Deadlock')->assertSee('x-data="cseReading"', false);
});
