<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * The analysed study guide behind the Math Olympiad hub: topic tiers
 * (must / should / best), the learning path (stages, prerequisites),
 * paper statistics (area shares, question-number slots, coverage) and the
 * public 26-week roadmap.
 *
 * The data lives in database/data/olympiad-guide.json, generated from the
 * research files (bdmo-topic-map, bdmo-blueprint and bdmo-course). Course
 * lesson plans and answers are deliberately left out of it.
 */
class OlympiadGuide
{
    public const CATEGORIES = ['primary', 'junior'];

    public const TIERS = ['must', 'should', 'good'];

    public const BANDS = ['often', 'regular', 'sometimes', 'rare'];

    private const BANGLA_DIGITS = ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯'];

    /**
     * @var array<string, mixed>|null
     */
    private static ?array $data = null;

    public static function path(): string
    {
        return database_path('data/olympiad-guide.json');
    }

    /**
     * @return array<string, mixed>
     */
    public static function data(): array
    {
        if (self::$data !== null) {
            return self::$data;
        }

        $path = self::path();
        $version = is_file($path) ? (string) filemtime($path) : 'missing';

        return self::$data = Cache::rememberForever("olympiad.guide.{$version}", function () use ($path): array {
            $decoded = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

            return is_array($decoded) ? $decoded : [];
        });
    }

    public static function forget(): void
    {
        self::$data = null;
    }

    public static function category(?string $category): string
    {
        return in_array($category, self::CATEGORIES, true) ? $category : 'primary';
    }

    /**
     * Topics of one category in learning order (stage, then position).
     *
     * @return array<string, array<string, mixed>>
     */
    public static function topics(string $category): array
    {
        $topics = array_filter(self::data()['topics'] ?? [], fn (array $topic): bool => $topic['cat'] === $category);

        uasort($topics, fn (array $a, array $b): int => [$a['stage'] ?? 99, $a['order'] ?? 99] <=> [$b['stage'] ?? 99, $b['order'] ?? 99]);

        return $topics;
    }

    /**
     * @return list<array{name: string, note: string}>
     */
    public static function stages(string $category): array
    {
        return self::data()['stages'][$category] ?? [];
    }

    /**
     * Study domains of a category: key => [Bangla, English, symbol].
     *
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function domains(string $category): array
    {
        $domains = [];

        foreach (self::data()['domains'][$category] ?? [] as [$key, $bn, $en, $symbol]) {
            $domains[$key] = [$bn, $en, $symbol];
        }

        return $domains;
    }

    /**
     * @return array<string, mixed>
     */
    public static function stats(): array
    {
        return self::data()['stats'] ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    public static function roadmap(): array
    {
        return self::data()['roadmap'] ?? [];
    }

    /**
     * How to approach a concept and the usual trap, in the current language.
     *
     * @return array{how: string, trap: string}|null
     */
    public static function tip(string $concept): ?array
    {
        $tip = self::data()['tips'][$concept] ?? null;

        if (! $tip) {
            return null;
        }

        return app()->getLocale() === 'en'
            ? ['how' => $tip[2], 'trap' => $tip[3]]
            : ['how' => $tip[0], 'trap' => $tip[1]];
    }

    /**
     * Topic cards for the topic map and the learning path, flattened for
     * Alpine (names, points and evidence already in the current language).
     *
     * @return list<array<string, mixed>>
     */
    public static function topicCards(string $category): array
    {
        $english = app()->getLocale() === 'en';
        $all = self::data()['topics'] ?? [];
        $moved = self::stats()['moved'] ?? [];
        $cards = [];

        foreach (self::topics($category) as $id => $topic) {
            $cards[] = [
                'id' => $id,
                'area' => $topic['area'],
                'tier' => $topic['tier'],
                'cls' => $english ? strtr($topic['cls'], array_flip(self::BANGLA_DIGITS)) : $topic['cls'],
                'name' => $english ? $topic['en'] : $topic['bn'],
                'points' => $english && $topic['points_en'] ? $topic['points_en'] : $topic['points_bn'],
                'evidence' => $english && $topic['evidence_en'] ? $topic['evidence_en'] : $topic['evidence_bn'],
                'concepts' => $topic['concepts'],
                'share' => $topic['share'],
                'presence' => $topic['presence'],
                'national' => $topic['national'][0] ?? null,
                'band' => $topic['band'],
                'stage' => $topic['stage'] ?? null,
                'order' => $topic['order'] ?? null,
                'pre' => array_values(array_filter(array_map(
                    fn (string $pre): ?array => isset($all[$pre]) ? ['id' => $pre, 'name' => $english ? $all[$pre]['en'] : $all[$pre]['bn']] : null,
                    $topic['pre'] ?? [],
                ))),
                'ask' => $topic['ask'] ?? [],
                'activity' => $topic['activity'] ?? null,
                'trap' => $topic['trap'] ?? null,
                'practice' => $topic['practice'] ?? ['base' => [], 'stretch' => [], 'peak' => []],
                'moved' => isset($moved[$id]) ? $moved[$id][$english ? 1 : 0] : null,
            ];
        }

        return $cards;
    }

    /**
     * Everything the statistics report draws, per category, with names in
     * the current language.
     *
     * @return array<string, mixed>
     */
    public static function reportPayload(): array
    {
        $english = app()->getLocale() === 'en';
        $stats = self::stats();
        $tips = self::data()['tips'] ?? [];

        return [
            'years' => $stats['years'] ?? [],
            'areas' => array_map(fn (array $names): string => $names[$english ? 1 : 0], $stats['areas'] ?? []),
            'concepts' => array_map(fn (array $concept): array => ['area' => $concept[0], 'name' => $concept[$english ? 2 : 1]], $stats['concepts'] ?? []),
            'cats' => $stats['cats'] ?? [],
            'must' => $stats['must'] ?? [],
            'tips' => array_map(fn (array $tip): array => ['how' => $tip[$english ? 2 : 0], 'trap' => $tip[$english ? 3 : 1]], $tips),
        ];
    }
}
