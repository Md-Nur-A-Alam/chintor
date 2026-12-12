<?php

use Cse\Models\Lesson;
use Cse\Models\LessonQuestion;

beforeEach(function () {
    $this->lesson = Lesson::create([
        'subject' => 'os', 'slug' => 'kernel', 'title' => 'Kernel', 'position' => 0,
        'lecture' => "# Kernel\n\nThe core of the OS.",
        'slides' => "# Slide one\n\nNote: say hello first\n\n---\n\n## Slide two",
    ]);
    Lesson::create(['subject' => 'os', 'slug' => 'threads', 'title' => 'Threads', 'position' => 1]);

    LessonQuestion::create(['lesson_id' => $this->lesson->id, 'type' => 'mcq', 'question' => 'Which runs in kernel mode?', 'options' => ['App', 'Driver'], 'answer' => 1, 'explanation' => 'Drivers do.', 'position' => 0]);
    LessonQuestion::create(['lesson_id' => $this->lesson->id, 'type' => 'truefalse', 'question' => 'A trap changes the mode bit.', 'answer' => true, 'position' => 1]);
    LessonQuestion::create(['lesson_id' => $this->lesson->id, 'type' => 'short', 'question' => 'Define kernel.', 'answer' => 'The privileged core.', 'marks' => 2, 'position' => 2]);
});

it('lists lessons by subject with their question counts', function () {
    $this->get('/cse/learn')
        ->assertOk()
        ->assertSee('Operating System')
        ->assertSee('Kernel')
        ->assertSee('3 questions');
});

it('shows a lesson with its lecture, slides and questions grouped by type', function () {
    $this->get('/cse/learn/os/kernel')
        ->assertOk()
        ->assertSee('The core of the OS.')
        ->assertSee('Slide one')
        ->assertSee('say hello first')
        ->assertSee('Which runs in kernel mode?')
        ->assertSee('The privileged core.')
        ->assertSee(__('cse::ui.learn.types.mcq'))
        ->assertSee('Threads');
});

it('splits slides on a line of three dashes', function () {
    expect($this->lesson->slideList())->toHaveCount(2)
        ->and($this->lesson->slideList()[0]['note'])->toBe('say hello first');
});

it('works out the right choice of a true or false question', function () {
    $question = LessonQuestion::query()->where('type', 'truefalse')->firstOrFail();

    expect($question->answerIndex())->toBe(0)
        ->and($question->choices())->toBe(['True', 'False']);
});

it('returns not found for an unknown lesson', function () {
    $this->get('/cse/learn/os/unknown')->assertNotFound();
});
