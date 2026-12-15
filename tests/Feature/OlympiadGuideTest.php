<?php

use App\Models\Book;
use App\Models\OlympiadQuestion;
use App\Support\OlympiadAnimations;
use App\Support\OlympiadSolutions;

/**
 * A two-question slice of the BdMO database in its real format (schema 1.1).
 */
function olympiadFixture(): string
{
    $path = tempnam(sys_get_temp_dir(), 'bdmo').'.json';

    file_put_contents($path, json_encode([
        'schema_version' => '1.1',
        'years' => [
            '2024' => [
                'primary' => [
                    'regional' => [
                        'dhaka' => [
                            'name_en' => 'Dhaka', 'name_bn' => 'ঢাকা', 'regions' => ['Dhaka'], 'date' => '2024-01-20',
                            'questions' => [[
                                'id' => '2024-primary-regional-dhaka-q01', 'no' => 1, 'marks' => null,
                                'text_bn' => 'একটি আয়তক্ষেত্রের ক্ষেত্রফল কত?', 'text_en' => 'What is the area of the rectangle?',
                                'figures' => ['figures/2024/2024_regional_dhaka_primary_q01_fig1.png'], 'answer' => null,
                                'concepts' => ['area', 'quad'], 'same_as' => [],
                            ]],
                        ],
                    ],
                    'national' => [
                        'date' => '2024-03-01', 'time_minutes' => 120,
                        'questions' => [[
                            'id' => '2024-primary-national-q02', 'no' => 2, 'marks' => 10,
                            'text_bn' => 'কতগুলো উপায়ে সাজানো যায়?', 'text_en' => 'In how many ways can they be arranged?',
                            'figures' => [], 'answer' => null, 'concepts' => ['perm', 'count'], 'same_as' => [],
                        ]],
                    ],
                ],
            ],
        ],
    ], JSON_UNESCAPED_UNICODE));

    return $path;
}

beforeEach(function () {
    $this->artisan('chintor:import-olympiad', ['path' => olympiadFixture()])->assertSuccessful();
});

test('the import stores questions with their main idea and area', function () {
    $question = OlympiadQuestion::firstWhere('code', '2024-primary-regional-dhaka-q01');

    expect(OlympiadQuestion::count())->toBe(2)
        ->and($question->main_concept)->toBe('area')
        ->and($question->area)->toBe('geo')
        ->and($question->concepts())->toBe(['area', 'quad'])
        ->and($question->figureUrls())->toBe(['/images/olympiad/2024/2024_regional_dhaka_primary_q01_fig1.png']);
});

test('importing again replaces the questions instead of adding copies', function () {
    $this->artisan('chintor:import-olympiad', ['path' => olympiadFixture()])->assertSuccessful();

    expect(OlympiadQuestion::count())->toBe(2);
});

test('the guide pages render in both languages', function (string $prefix) {
    foreach ([
        '/math-olympiad', '/math-olympiad/analysis', '/math-olympiad/questions', '/math-olympiad/questions?view=stats',
        '/math-olympiad/topics/area', '/math-olympiad/topic-map', '/math-olympiad/topic-map?category=junior',
        '/math-olympiad/learning-path', '/math-olympiad/report', '/math-olympiad/roadmap',
    ] as $url) {
        $this->get($prefix.$url)->assertOk();
    }
})->with(['bn' => '', 'en' => '/en']);

test('the question bank filters by topic, area and round', function () {
    $this->get('/math-olympiad/questions?topic=perm')->assertSee('কতগুলো উপায়ে সাজানো যায়?')->assertDontSee('আয়তক্ষেত্রের');
    $this->get('/math-olympiad/questions?area=geo')->assertSee('আয়তক্ষেত্রের')->assertDontSee('সাজানো যায়');
    $this->get('/math-olympiad/questions?round=national')->assertSee('সাজানো যায়')->assertDontSee('আয়তক্ষেত্রের');
    $this->get('/math-olympiad/questions?figures=1')->assertSee('আয়তক্ষেত্রের')->assertDontSee('সাজানো যায়');
});

test('list filters take several values and can be combined', function () {
    $this->get('/math-olympiad/questions?topic[]=area&topic[]=perm')->assertSee('আয়তক্ষেত্রের')->assertSee('সাজানো যায়');
    $this->get('/math-olympiad/questions?topic[]=perm&topic[]=count&match=all')->assertSee('সাজানো যায়')->assertDontSee('আয়তক্ষেত্রের');
    $this->get('/math-olympiad/questions?topic[]=perm&topic[]=area&match=all')->assertDontSee('সাজানো যায়')->assertDontSee('আয়তক্ষেত্রের');
    $this->get('/math-olympiad/questions?round[]=national&round[]=regional&year[]=2024')->assertSee('সাজানো যায়')->assertSee('আয়তক্ষেত্রের');
    $this->get('/math-olympiad/questions?category[]=junior')->assertDontSee('সাজানো যায়')->assertDontSee('আয়তক্ষেত্রের');
    $this->get('/math-olympiad/questions?code[]=2024-primary-national-q02')->assertSee('সাজানো যায়')->assertDontSee('আয়তক্ষেত্রের');
});

test('a question printed in several sets is listed once unless repeats are asked for', function () {
    $twin = OlympiadQuestion::firstWhere('code', '2024-primary-regional-dhaka-q01')->replicate();
    $twin->fill(['code' => '2024-primary-regional-sylhet-q01', 'set_key' => 'sylhet', 'same_as' => ['2024-primary-regional-dhaka-q01']])->save();
    OlympiadQuestion::firstWhere('code', '2024-primary-regional-dhaka-q01')->update(['same_as' => ['2024-primary-regional-sylhet-q01']]);

    $this->get('/math-olympiad/questions?area[]=geo')->assertSee('১টি প্রশ্ন পাওয়া গেছে');
    $this->get('/math-olympiad/questions?area[]=geo&repeats=1')->assertSee('২টি প্রশ্ন পাওয়া গেছে');
});

test('the analysis tab counts topics over the filtered questions', function () {
    $this->get('/math-olympiad/questions?view=stats&round[]=national')
        ->assertOk()
        ->assertSee('বিন্যাস (সাজানো)')
        ->assertDontSee('ক্ষেত্রফল</span>', false);
});

test('a topic page lists its questions and recommends the volume that teaches it', function () {
    Book::factory()->create(['slug' => 'tutuler-onko-khata-3', 'title' => ['bn' => 'তুতুলের অঙ্ক খাতা — খণ্ড ৩']]);

    $this->get('/math-olympiad/topics/area')
        ->assertSee('আয়তক্ষেত্রের')
        ->assertSee('তুতুলের অঙ্ক খাতা — খণ্ড ৩');
});

test('an unknown topic is not found', function () {
    $this->get('/math-olympiad/topics/not-a-topic')->assertNotFound();
});

test('a solved question shows its worked solution, answer and notes', function () {
    OlympiadQuestion::firstWhere('code', '2024-primary-national-q02')
        ->update(['code' => '2026-junior-national-q01', 'year' => 2026]);

    $this->get('/math-olympiad/questions')
        ->assertSee('সমাধান ও উত্তর')
        ->assertSee('c = 5/36')
        ->assertSee('যা জানতে হবে');
});

test('a twin question shares the solution written for its original', function () {
    $twin = OlympiadQuestion::firstWhere('code', '2024-primary-national-q02');
    $twin->update(['code' => '2026-junior-regional-test-q01', 'year' => 2026, 'same_as' => ['2026-junior-national-q01']]);

    expect(OlympiadSolutions::for($twin->fresh())['answer'])->toBe('c = 5/36')
        ->and(OlympiadSolutions::for(OlympiadQuestion::firstWhere('code', '2024-primary-regional-dhaka-q01')->fill(['code' => '1999-primary-national-q01'])))->toBeNull();
});

test('a question with an animated solution has its own page and is linked from the question card', function () {
    OlympiadQuestion::firstWhere('code', '2024-primary-regional-dhaka-q01')
        ->update(['code' => '2026-primary-regional-dhaka-q02', 'year' => 2026]);

    $this->get('/math-olympiad/solutions/2026-primary-regional-dhaka-q02')
        ->assertOk()
        ->assertSee('আগে নিজে চেষ্টা করো')
        ->assertSee('32 বর্গ সেমি')
        ->assertSee('images/olympiad/posters/2026-primary-regional-dhaka-q02.png', false)
        ->assertSee('"answer":32', false);

    $this->get('/en/math-olympiad/solutions/2026-primary-regional-dhaka-q02')->assertOk()->assertSee('Try it yourself first');

    $this->get('/math-olympiad/questions')->assertSee('/math-olympiad/solutions/2026-primary-regional-dhaka-q02', false);
});

test('a question without an animated solution, or an unknown code, has no solution page', function () {
    $this->get('/math-olympiad/solutions/2024-primary-national-q02')->assertNotFound();
    $this->get('/math-olympiad/solutions/1999-primary-national-q99')->assertNotFound();
});

test('every animated solution file is complete and its answer matches the written solution', function () {
    foreach (glob(OlympiadAnimations::directory().'/*.json') as $file) {
        $code = basename($file, '.json');
        $animation = OlympiadAnimations::find($code);
        $written = OlympiadSolutions::year((int) substr($code, 0, 4))[$code] ?? null;

        expect($animation)->not->toBeNull()
            ->and($animation['code'])->toBe($code)
            ->and($animation['scene']['steps'])->not->toBeEmpty()
            ->and($written)->not->toBeNull()
            ->and((string) $written['answer'])->toContain((string) $animation['answer']);
    }
});
