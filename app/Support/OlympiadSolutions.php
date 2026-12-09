<?php

namespace App\Support;

use App\Models\OlympiadQuestion;
use Illuminate\Support\Facades\Cache;

/**
 * Chintor's own worked solutions to past BdMO questions (the papers print
 * no answers). One JSON file per year in database/data/olympiad-solutions,
 * keyed by question code. A question with twins (same_as) shares the
 * solution written for any one of them.
 *
 * Each entry: answer, steps[], optional figure (inline SVG), topics[]
 * (concept keys), theorems[] and tricks[] (names only).
 */
class OlympiadSolutions
{
    /**
     * @var array<int, array<string, array<string, mixed>>>
     */
    private static array $years = [];

    public static function directory(): string
    {
        return database_path('data/olympiad-solutions');
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function year(int $year): array
    {
        if (isset(self::$years[$year])) {
            return self::$years[$year];
        }

        $path = self::directory()."/{$year}.json";
        $version = is_file($path) ? (string) filemtime($path) : 'missing';

        return self::$years[$year] = Cache::rememberForever("olympiad.solutions.{$year}.{$version}", function () use ($path): array {
            $decoded = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

            return is_array($decoded) ? $decoded : [];
        });
    }

    /**
     * @return array{answer: string, steps: list<string>, figure?: string, topics: list<string>, theorems: list<string>, tricks: list<string>}|null
     */
    public static function for(OlympiadQuestion $question): ?array
    {
        $codes = array_merge([$question->code], $question->same_as ?? []);

        foreach ($codes as $code) {
            $year = (int) substr((string) $code, 0, 4);
            $solution = self::year($year)[$code] ?? null;

            if (is_array($solution) && filled($solution['answer'] ?? null)) {
                return $solution + ['steps' => [], 'topics' => [], 'theorems' => [], 'tricks' => []];
            }
        }

        return null;
    }

    /**
     * All years that have a solutions file.
     *
     * @return list<int>
     */
    public static function years(): array
    {
        $years = array_map(
            fn (string $file): int => (int) basename($file, '.json'),
            glob(self::directory().'/*.json') ?: [],
        );
        rsort($years);

        return $years;
    }

    /**
     * How often each topic, theorem and trick is needed across every solved question.
     *
     * @return array{solved: int, topics: array<string, int>, theorems: array<string, int>, tricks: array<string, int>}
     */
    public static function frequencies(): array
    {
        $totals = ['solved' => 0, 'topics' => [], 'theorems' => [], 'tricks' => []];

        foreach (self::years() as $year) {
            foreach (self::year($year) as $solution) {
                $totals['solved']++;

                foreach (['topics', 'theorems', 'tricks'] as $kind) {
                    foreach (array_unique($solution[$kind] ?? []) as $name) {
                        $totals[$kind][$name] = ($totals[$kind][$name] ?? 0) + 1;
                    }
                }
            }
        }

        foreach (['topics', 'theorems', 'tricks'] as $kind) {
            arsort($totals[$kind]);
        }

        return $totals;
    }
}
