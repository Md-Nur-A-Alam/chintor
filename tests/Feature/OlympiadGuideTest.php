<?php

use App\Models\Book;
use App\Models\OlympiadQuestion;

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
    foreach (['/math-olympiad', '/math-olympiad/analysis', '/math-olympiad/questions', '/math-olympiad/topics/area'] as $url) {
        $this->get($prefix.$url)->assertOk();
    }
})->with(['bn' => '', 'en' => '/en']);

test('the question bank filters by topic, area and round', function () {
    $this->get('/math-olympiad/questions?topic=perm')->assertSee('কতগুলো উপায়ে সাজানো যায়?')->assertDontSee('আয়তক্ষেত্রের');
    $this->get('/math-olympiad/questions?area=geo')->assertSee('আয়তক্ষেত্রের')->assertDontSee('সাজানো যায়');
    $this->get('/math-olympiad/questions?round=national')->assertSee('সাজানো যায়')->assertDontSee('আয়তক্ষেত্রের');
    $this->get('/math-olympiad/questions?figures=1')->assertSee('আয়তক্ষেত্রের')->assertDontSee('সাজানো যায়');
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
