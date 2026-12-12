<?php

namespace Cse\Console;

use Cse\Models\Question;
use Cse\Models\Topic;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use JsonException;

/**
 * One-time move of the original app's question bank into MySQL: the 19
 * subjects with their lectures, about 12,900 MCQs (hand-written, generated
 * drills) and the real past questions in archive.json. Point it at the old
 * app's content-bank folder, for example
 * "CSE- Recruitment/career-hub/content-bank" (kept out of git).
 */
class ImportBankCommand extends Command
{
    protected $signature = 'cse:import-bank
        {source : The old app\'s content-bank folder}
        {--force : Replace a bank that is already in the database}';

    protected $description = 'Move the CSE Pathway question bank and lectures from the original files into MySQL';

    private const IMAGE_PATH = '/cse-assets/bank/img/';

    public function handle(): int
    {
        $source = rtrim((string) $this->argument('source'), '/\\');

        if (! $this->option('force') && Topic::query()->exists()) {
            $this->components->error('The question bank already has data. Run with --force to replace it.');

            return self::FAILURE;
        }

        try {
            $meta = $this->read("{$source}/topics.json");
            $archive = $this->read("{$source}/archive.json");
        } catch (JsonException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $counts = ['curated' => 0, 'generated' => 0, 'past' => 0];

        DB::connection('cse')->transaction(function () use ($source, $meta, $archive, &$counts): void {
            Question::query()->delete();
            Topic::query()->delete();

            foreach (array_values($meta['topics'] ?? []) as $position => $topic) {
                $slug = $topic['id'];
                $lecturePath = "{$source}/{$slug}/lecture.md";

                Topic::create([
                    'slug' => $slug,
                    'name' => $topic['name'],
                    'name_bn' => $topic['bn'] ?? null,
                    'weight' => $topic['weight'] ?? 2,
                    'summary' => $topic['summary'] ?? null,
                    'lecture' => is_file($lecturePath) ? str_replace('(/bank/img/', '('.self::IMAGE_PATH, (string) file_get_contents($lecturePath)) : null,
                    'position' => $position,
                ]);

                foreach (['q1.json' => 'curated', 'q-gen.json' => 'generated'] as $file => $kind) {
                    if (! is_file("{$source}/{$slug}/{$file}")) {
                        continue;
                    }

                    $rows = array_map(fn (array $item): array => $this->row($slug, $kind, $item), $this->read("{$source}/{$slug}/{$file}"));
                    $counts[$kind] += count($rows);

                    foreach (array_chunk($rows, 300) as $chunk) {
                        Question::query()->insert($chunk);
                    }
                }
            }

            $past = array_map(fn (array $item): array => [
                'topic_slug' => $item['topic'],
                'kind' => 'past',
                'level' => $item['level'] ?? 1,
                'question' => $item['q'],
                'options' => json_encode($item['options'], JSON_UNESCAPED_UNICODE),
                'answer' => $item['answer'],
                'explanation' => $item['explain'] ?? null,
                'exam' => $item['exam'] ?? null,
                'year' => $item['year'] ?? null,
                'source' => $item['source']['name'] ?? null,
                'source_url' => $item['source']['url'] ?? null,
            ], $archive['questions'] ?? []);
            $counts['past'] = count($past);

            foreach (array_chunk($past, 300) as $chunk) {
                Question::query()->insert($chunk);
            }
        });

        $this->components->info(sprintf(
            'Question bank: %d topics, %d hand-written, %d generated and %d past questions.',
            Topic::query()->count(),
            $counts['curated'],
            $counts['generated'],
            $counts['past'],
        ));

        return self::SUCCESS;
    }

    /**
     * @param  list<mixed>  $item  [question, options, answer index, explanation, level]
     * @return array<string, mixed>
     */
    private function row(string $topic, string $kind, array $item): array
    {
        return [
            'topic_slug' => $topic,
            'kind' => $kind,
            'level' => $item[4] ?? 1,
            'question' => $item[0],
            'options' => json_encode(array_map('strval', $item[1]), JSON_UNESCAPED_UNICODE),
            'answer' => $item[2],
            'explanation' => $item[3] ?? null,
        ];
    }

    /**
     * @return array<mixed>
     *
     * @throws JsonException
     */
    private function read(string $path): array
    {
        if (! is_file($path)) {
            throw new JsonException("File not found: {$path}");
        }

        return json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    }
}
