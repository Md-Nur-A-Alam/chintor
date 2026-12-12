<?php

use Cse\Models\Question;
use Cse\Models\Topic;

beforeEach(function () {
    $this->topic = Topic::create(['slug' => 'dsa', 'name' => 'Data structures', 'name_bn' => 'ডাটা স্ট্রাকচার', 'weight' => 3, 'lecture' => "## Stacks\n\n<script>alert(1)</script>\n\n![x](/cse-assets/bank/img/stack.svg)"]);

    foreach (range(1, 25) as $number) {
        Question::create(['topic_slug' => 'dsa', 'kind' => 'curated', 'level' => $number <= 20 ? 1 : 3, 'question' => "Question number {$number}", 'options' => ['A1', 'B2', 'C3', 'D4'], 'answer' => 1, 'explanation' => 'Because **B**.']);
    }

    Question::create(['topic_slug' => 'dsa', 'kind' => 'past', 'level' => 2, 'question' => 'A real past question', 'options' => ['x', 'y'], 'answer' => 0, 'exam' => 'BB AD (ICT)', 'year' => '2023', 'source' => 'Satt Academy', 'source_url' => 'https://example.com/q']);
});

it('lists subjects with their question counts', function () {
    $this->get('/cse/bank')
        ->assertOk()
        ->assertSee('Data structures')
        ->assertSee('26 questions');
});

it('shows a lecture with unsafe HTML escaped', function () {
    $this->get('/cse/bank/dsa')
        ->assertOk()
        ->assertSee('Stacks')
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('shows the subject in Bangla when that language is chosen', function () {
    $this->withSession(['cse.locale' => 'bn'])->get('/cse/bank/dsa')->assertSee('ডাটা স্ট্রাকচার');
});

it('pages practice questions twenty at a time and filters by level', function () {
    $this->get('/cse/bank/dsa/practice')
        ->assertOk()
        ->assertSee('Question number 1')
        ->assertDontSee('Question number 21')
        ->assertViewHas('questions', fn ($questions): bool => $questions->count() === 20 && $questions->total() === 26);

    $this->get('/cse/bank/dsa/practice?level=3')
        ->assertSee('Question number 21')
        ->assertDontSee('Question number 1<', false);
});

it('ignores an unknown level or type filter', function () {
    $this->get('/cse/bank/dsa/practice?level=9&kind=nope')->assertOk()->assertViewHas('questions', fn ($questions): bool => $questions->total() === 26);
});

it('returns not found for an unknown subject', function () {
    $this->get('/cse/bank/unknown')->assertNotFound();
});

it('shows past questions with their source and year filter', function () {
    $this->get('/cse/archive')
        ->assertOk()
        ->assertSee('A real past question')
        ->assertSee('Satt Academy')
        ->assertDontSee('Question number 1<', false);

    $this->get('/cse/archive?year=2011')->assertSee(__('cse::ui.bank.empty'));
});
