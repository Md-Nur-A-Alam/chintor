<?php

namespace App\Console\Commands;

use App\Models\OlympiadQuestion;
use App\Support\OlympiadConcepts;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Loads the BdMO question database (schema 1.1, see the bdmo-db README)
 * into olympiad_questions for the Math Olympiad guide. Run it again after
 * the JSON file changes; every question is replaced by its latest version.
 *
 * Figures are served from public/images/olympiad/<year>/ (copied from
 * bdmo-db/figures/).
 */
class ImportOlympiadQuestions extends Command
{
    protected $signature = 'chintor:import-olympiad
        {path? : The bdmo-questions.json file (default: database/data/bdmo-questions.json)}';

    protected $description = 'Import past BdMO Primary and Junior questions for the Math Olympiad guide';

    public function handle(): int
    {
        $path = $this->argument('path') ?? database_path('data/bdmo-questions.json');
        $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        if (! is_array($data) || ! isset($data['years'])) {
            $this->error("Could not read the question database: {$path}");

            return self::FAILURE;
        }

        $count = 0;

        DB::transaction(function () use ($data, &$count): void {
            DB::table('olympiad_question_concepts')->delete();
            OlympiadQuestion::query()->delete();

            foreach ($data['years'] as $year => $yearData) {
                foreach (OlympiadQuestion::CATEGORIES as $category) {
                    foreach ($yearData[$category] ?? [] as $round => $roundData) {
                        // The national round is one paper; the other rounds hold several sets (regions).
                        $sets = $round === 'national' ? ['' => $roundData] : $roundData;

                        foreach ($sets as $setKey => $set) {
                            foreach ($set['questions'] ?? [] as $question) {
                                $this->store((int) $year, $category, $round, (string) $setKey, $set, $question);
                                $count++;
                            }
                        }
                    }
                }
            }
        });

        Cache::forget(OlympiadQuestion::STATS_CACHE_KEY);

        $this->info("{$count}টি অলিম্পিয়াড প্রশ্ন ইমপোর্ট হয়েছে।");

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $set
     * @param  array<string, mixed>  $question
     */
    private function store(int $year, string $category, string $round, string $setKey, array $set, array $question): void
    {
        $concepts = array_values(array_filter($question['concepts'] ?? [], fn ($concept) => is_string($concept) && OlympiadConcepts::exists($concept)));
        $main = $concepts[0] ?? null;

        $model = OlympiadQuestion::create([
            'code' => $question['id'],
            'year' => $year,
            'category' => $category,
            'round' => $round,
            'set_key' => $setKey !== '' ? $setKey : null,
            'set_name' => $setKey !== '' ? ['bn' => $set['name_bn'] ?? null, 'en' => $set['name_en'] ?? null] : null,
            'paper_date' => $set['date'] ?? null,
            'number' => (int) ($question['no'] ?? 0),
            'marks' => $question['marks'] ?? null,
            'text_bn' => $question['text_bn'] ?? null,
            'text_en' => $question['text_en'] ?? null,
            'figures' => $question['figures'] ?? [],
            'main_concept' => $main,
            'area' => $main ? OlympiadConcepts::areaOf($main) : null,
            'same_as' => $question['same_as'] ?? [],
            'note' => $question['note'] ?? null,
            'review' => $question['review'] ?? null,
        ]);

        DB::table('olympiad_question_concepts')->insert(array_map(fn (string $concept): array => [
            'olympiad_question_id' => $model->id,
            'concept' => $concept,
            'is_main' => $concept === $main,
        ], array_unique($concepts)));
    }
}
