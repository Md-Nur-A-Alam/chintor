<?php

namespace Cse\Console;

use Cse\Models\Lesson;
use Cse\Models\LessonQuestion;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use JsonException;

/**
 * One-time move of the original app's lessons into MySQL: for each folder
 * "{subject}/{lesson}" it reads lecture.md, slides.md and questions.json.
 * Point it at the old app's content folder, for example
 * "CSE- Recruitment/career-hub/content" (kept out of git).
 */
class ImportLearnCommand extends Command
{
    protected $signature = 'cse:import-learn
        {source : The old app\'s content folder}
        {--force : Replace lessons that are already in the database}';

    protected $description = 'Move the CSE Pathway lessons from the original files into MySQL';

    public function handle(): int
    {
        $source = rtrim((string) $this->argument('source'), '/\\');

        if (! $this->option('force') && Lesson::query()->exists()) {
            $this->components->error('Lessons already exist. Run with --force to replace them.');

            return self::FAILURE;
        }

        $questions = 0;
        $lessons = 0;

        try {
            DB::connection('cse')->transaction(function () use ($source, &$questions, &$lessons): void {
                LessonQuestion::query()->delete();
                Lesson::query()->delete();

                foreach (glob("{$source}/*", GLOB_ONLYDIR) ?: [] as $subjectDir) {
                    foreach (glob("{$subjectDir}/*", GLOB_ONLYDIR) ?: [] as $position => $lessonDir) {
                        $lecture = $this->file("{$lessonDir}/lecture.md");

                        $lesson = Lesson::create([
                            'subject' => basename($subjectDir),
                            'slug' => basename($lessonDir),
                            'title' => $this->title($lecture, basename($lessonDir)),
                            'lecture' => $lecture,
                            'slides' => $this->file("{$lessonDir}/slides.md"),
                            'position' => $position,
                        ]);
                        $lessons++;

                        $rows = [];

                        foreach ($this->questions("{$lessonDir}/questions.json") as $index => $item) {
                            $rows[] = [
                                'lesson_id' => $lesson->id,
                                'ref' => $item['id'] ?? null,
                                'type' => $item['type'],
                                'level' => $item['level'] ?? 1,
                                'marks' => $item['marks'] ?? null,
                                'question' => $item['q'],
                                'options' => isset($item['options']) ? json_encode($item['options'], JSON_UNESCAPED_UNICODE) : null,
                                'answer' => json_encode($item['answer'] ?? null, JSON_UNESCAPED_UNICODE),
                                'explanation' => $item['explain'] ?? null,
                                'position' => $index,
                            ];
                        }

                        $questions += count($rows);
                        LessonQuestion::query()->insert($rows);
                    }
                }
            });
        } catch (JsonException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info("Lessons: {$lessons} lessons and {$questions} practice questions.");

        return self::SUCCESS;
    }

    private function file(string $path): ?string
    {
        return is_file($path) ? (string) file_get_contents($path) : null;
    }

    private function title(?string $lecture, string $fallback): string
    {
        return $lecture !== null && preg_match('/^#\s+(.+)$/m', $lecture, $match) ? trim($match[1]) : ucwords(str_replace('-', ' ', $fallback));
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws JsonException
     */
    private function questions(string $path): array
    {
        return is_file($path) ? json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR) : [];
    }
}
