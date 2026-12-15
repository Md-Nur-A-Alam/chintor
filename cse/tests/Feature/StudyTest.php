<?php

use Cse\Models\Admin;
use Cse\Models\Attempt;
use Cse\Models\Exam;
use Cse\Models\Lesson;
use Cse\Models\LessonQuestion;
use Cse\Models\Question;
use Cse\Models\Review;
use Cse\Models\Topic;
use Illuminate\Support\Carbon;

beforeEach(function () {
    Topic::create(['slug' => 'dsa', 'name' => 'Data structures', 'weight' => 3]);
    $this->question = Question::create(['topic_slug' => 'dsa', 'kind' => 'curated', 'level' => 1, 'question' => 'Which is LIFO?', 'options' => ['Queue', 'Stack'], 'answer' => 1]);
    $this->admin = auth('cse')->user();
});

it('marks an answer on the server and queues a wrong one for tomorrow', function () {
    $this->postJson('/cse/attempts', ['type' => 'bank', 'id' => $this->question->id, 'choice' => 0])
        ->assertOk()
        ->assertJson(['correct' => false, 'answer' => 1, 'due' => 0]);

    expect(Attempt::where('admin_id', $this->admin->id)->where('correct', false)->where('topic_slug', 'dsa')->exists())->toBeTrue();

    $review = Review::where('admin_id', $this->admin->id)->first();
    expect($review->box)->toBe(1)
        ->and($review->due_on->toDateString())->toBe(today()->addDay()->toDateString());
});

it('moves a revised question up a box and lets it go after the last box', function () {
    Review::create(['admin_id' => $this->admin->id, 'question_type' => 'bank', 'question_id' => $this->question->id, 'topic_slug' => 'dsa', 'box' => 3, 'due_on' => today()]);

    $this->postJson('/cse/attempts', ['type' => 'bank', 'id' => $this->question->id, 'choice' => 1, 'mode' => 'review'])->assertJson(['correct' => true]);
    expect(Review::first()->box)->toBe(4);

    $this->postJson('/cse/attempts', ['type' => 'bank', 'id' => $this->question->id, 'choice' => 1, 'mode' => 'review']);
    expect(Review::count())->toBe(0);
});

it('marks lesson choice questions but not open answers', function () {
    $lesson = Lesson::create(['subject' => 'os', 'slug' => 'kernel', 'title' => 'Kernel', 'position' => 0]);
    $choice = LessonQuestion::create(['lesson_id' => $lesson->id, 'type' => 'truefalse', 'question' => 'Traps change mode.', 'answer' => true, 'position' => 0]);
    $open = LessonQuestion::create(['lesson_id' => $lesson->id, 'type' => 'short', 'question' => 'Define kernel.', 'answer' => 'Core.', 'position' => 1]);

    $this->postJson('/cse/attempts', ['type' => 'lesson', 'id' => $choice->id, 'choice' => 0])->assertJson(['correct' => true]);
    $this->postJson('/cse/attempts', ['type' => 'lesson', 'id' => $open->id, 'choice' => 0])->assertNotFound();
});

it('rejects answers to unknown questions', function () {
    $this->postJson('/cse/attempts', ['type' => 'bank', 'id' => 999999, 'choice' => 0])->assertNotFound();
    $this->postJson('/cse/attempts', ['type' => 'other', 'id' => 1, 'choice' => 0])->assertUnprocessable();
});

it('shows today, the streak and weak topics on the dashboard', function () {
    foreach ([2, 1, 0] as $daysAgo) {
        foreach (range(1, 3) as $unused) {
            Attempt::create(['admin_id' => $this->admin->id, 'question_type' => 'bank', 'question_id' => $this->question->id, 'topic_slug' => 'dsa', 'correct' => $daysAgo === 0, 'answered_at' => Carbon::now()->subDays($daysAgo)]);
        }
    }

    $this->get('/cse')
        ->assertOk()
        ->assertSee('Data structures')
        ->assertViewHas('study', fn (array $study): bool => $study['today'] === 3 && $study['streak'] === 3 && $study['accuracy'] === 33 && $study['weak']->first()['accuracy'] === 33);
});

it('saves the daily goal within limits', function () {
    $this->put('/cse/settings/goal', ['daily_goal' => 60])->assertRedirect();
    expect($this->admin->fresh()->daily_goal)->toBe(60);

    $this->put('/cse/settings/goal', ['daily_goal' => 1])->assertSessionHasErrors('daily_goal');
});

it('filters practice to wrong, untried and bookmarked questions', function () {
    $other = Question::create(['topic_slug' => 'dsa', 'kind' => 'curated', 'level' => 1, 'question' => 'Which is FIFO?', 'options' => ['Queue', 'Stack'], 'answer' => 0]);
    $this->postJson('/cse/attempts', ['type' => 'bank', 'id' => $this->question->id, 'choice' => 0]);
    $this->admin->progress()->create(['key' => 'bookmarks', 'data' => [$other->id], 'updated_at' => now()]);

    $this->get('/cse/bank/dsa/practice?status=wrong')->assertSee('Which is LIFO?')->assertDontSee('Which is FIFO?');
    $this->get('/cse/bank/dsa/practice?status=new')->assertSee('Which is FIFO?')->assertDontSee('Which is LIFO?');
    $this->get('/cse/bank/dsa/practice?status=saved')->assertSee('Which is FIFO?')->assertDontSee('Which is LIFO?');
});

it('lists questions due for revision and only those', function () {
    Review::create(['admin_id' => $this->admin->id, 'question_type' => 'bank', 'question_id' => $this->question->id, 'topic_slug' => 'dsa', 'box' => 1, 'due_on' => today()->addDays(2)]);
    $this->get('/cse/review')->assertOk()->assertSee(__('cse::ui.review.empty'));

    Review::query()->update(['due_on' => today()]);
    $this->get('/cse/review')->assertOk()->assertSee('Which is LIFO?');
});

it('runs a mock exam with negative marking and keeps it private', function () {
    foreach (range(1, 30) as $number) {
        Question::create(['topic_slug' => 'dsa', 'kind' => 'past', 'level' => 2, 'question' => "Past {$number}", 'options' => ['a', 'b'], 'answer' => 0]);
    }

    $this->post('/cse/exam', ['size' => 25, 'minutes' => 20, 'negative' => '0.25', 'source' => 'past'])->assertRedirect();
    $exam = Exam::firstOrFail();
    expect($exam->questions)->toHaveCount(25);

    $this->get("/cse/exam/{$exam->id}")->assertOk()->assertSee('Past');

    [$first, $second] = $exam->questions;
    $this->post("/cse/exam/{$exam->id}", ['answers' => [$first => 0, $second => 1]])->assertRedirect("/cse/exam/{$exam->id}/result");

    $exam->refresh();
    expect($exam->correct)->toBe(1)->and($exam->wrong)->toBe(1)->and($exam->score)->toBe(0.75)
        ->and(Attempt::where('mode', 'exam')->count())->toBe(2);

    $this->get("/cse/exam/{$exam->id}/result")->assertOk()->assertSee('0.75');

    $this->actingAs(Admin::factory()->create(), 'cse')->get("/cse/exam/{$exam->id}/result")->assertNotFound();
});

it('shows flashcards for open-answer lesson questions', function () {
    $lesson = Lesson::create(['subject' => 'os', 'slug' => 'kernel', 'title' => 'Kernel', 'position' => 0]);
    LessonQuestion::create(['lesson_id' => $lesson->id, 'type' => 'viva', 'question' => 'What is a kernel?', 'answer' => 'The core.', 'position' => 0]);
    LessonQuestion::create(['lesson_id' => $lesson->id, 'type' => 'mcq', 'question' => 'Pick one', 'options' => ['a', 'b'], 'answer' => 0, 'position' => 1]);

    $this->get('/cse/flashcards')->assertOk()->assertSee('What is a kernel?')->assertDontSee('Pick one');
});
