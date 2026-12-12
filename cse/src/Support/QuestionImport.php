<?php

namespace Cse\Support;

use Cse\Models\Question;
use Cse\Models\Topic;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Reads a JSON file of MCQs, checks every question and says what would be
 * added, skipped as a duplicate or rejected (and why), before anything is
 * saved. Accepted shapes: a list of questions, or {"defaults": {...},
 * "questions": [...]} where defaults fill fields a question leaves out.
 *
 * Fields of a question:
 *   question (required)  text, Markdown allowed
 *   options (required)   2 to 6 texts
 *   answer (required)    0-based index (0 = first), a letter "A"–"F", or the
 *                        exact text of the right option
 *   topic                topic slug or name (English or Bangla)
 *   explanation, level (1–3), kind (curated|past|generated),
 *   exam, year, source, source_url
 */
class QuestionImport
{
    public const MAX_BYTES = 5_000_000;

    private const FIELDS = ['question', 'options', 'answer', 'topic', 'explanation', 'level', 'kind', 'exam', 'year', 'source', 'source_url'];

    /**
     * @var Collection<string, Topic>
     */
    private Collection $topics;

    /**
     * @var array<string, true>
     */
    private array $seen = [];

    /**
     * @var array<string, array{slug: string, name: string}>
     */
    private array $newTopics = [];

    /**
     * Normalised question texts already saved, per topic.
     *
     * @var array<string, array<string, true>>
     */
    private array $existing = [];

    public function __construct(private bool $createTopics = false)
    {
        $this->topics = Topic::query()->get()->flatMap(fn (Topic $topic): array => array_filter([
            Str::lower($topic->slug) => $topic,
            Str::lower($topic->name) => $topic,
            $topic->name_bn ? Str::lower($topic->name_bn) : null => $topic,
        ], fn ($value, $key): bool => $key !== '', ARRAY_FILTER_USE_BOTH));
    }

    /**
     * @return array{error: ?string, rows: list<array{number: int, data: array<string, mixed>, errors: list<string>, duplicate: bool}>, new_topics: list<array{slug: string, name: string}>}
     */
    public function check(string $json): array
    {
        if (strlen($json) > self::MAX_BYTES) {
            return ['error' => __('cse::ui.panel.import.too_big'), 'rows' => [], 'new_topics' => []];
        }

        $decoded = json_decode($json, true);

        if (! is_array($decoded)) {
            return ['error' => __('cse::ui.panel.import.bad_json', ['reason' => json_last_error_msg()]), 'rows' => [], 'new_topics' => []];
        }

        $defaults = is_array($decoded['defaults'] ?? null) ? $decoded['defaults'] : [];
        $items = array_is_list($decoded) ? $decoded : ($decoded['questions'] ?? null);

        if (! is_array($items) || $items === []) {
            return ['error' => __('cse::ui.panel.import.no_questions'), 'rows' => [], 'new_topics' => []];
        }

        $rows = [];
        foreach (array_values($items) as $index => $item) {
            $rows[] = ['number' => $index + 1] + $this->row(is_array($item) ? array_merge($defaults, $item) : [], $index);
        }

        return ['error' => null, 'rows' => $rows, 'new_topics' => array_values($this->newTopics)];
    }

    /**
     * Save the questions that passed: create any new topics, skip duplicates.
     *
     * @param  list<array{number: int, data: array<string, mixed>, errors: list<string>, duplicate: bool}>  $rows
     */
    public function save(array $rows, array $newTopics): int
    {
        $position = (int) Topic::query()->max('position');

        foreach ($newTopics as $topic) {
            Topic::query()->firstOrCreate(['slug' => $topic['slug']], ['name' => $topic['name'], 'weight' => 2, 'position' => ++$position]);
        }

        $saved = 0;
        foreach ($rows as $row) {
            if ($row['errors'] === [] && ! $row['duplicate']) {
                Question::query()->create($row['data']);
                $saved++;
            }
        }

        return $saved;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{data: array<string, mixed>, errors: list<string>, duplicate: bool}
     */
    private function row(array $item, int $index): array
    {
        $errors = [];
        $text = trim((string) ($item['question'] ?? ''));
        $options = array_values(array_map(fn ($option): string => trim((string) $option), is_array($item['options'] ?? null) ? $item['options'] : []));

        if ($text === '') {
            $errors[] = __('cse::ui.panel.import.errors.question');
        }

        if (count($options) < 2 || count($options) > 6 || in_array('', $options, true)) {
            $errors[] = __('cse::ui.panel.import.errors.options');
        }

        $answer = $this->answerIndex($item['answer'] ?? null, $options);
        if ($answer === null) {
            $errors[] = __('cse::ui.panel.import.errors.answer');
        }

        $topicSlug = $this->topicSlug((string) ($item['topic'] ?? ''), $errors);

        $kind = (string) ($item['kind'] ?? (isset($item['exam']) || isset($item['year']) ? 'past' : 'curated'));
        if (! in_array($kind, Question::KINDS, true)) {
            $errors[] = __('cse::ui.panel.import.errors.kind');
        }

        $level = (int) ($item['level'] ?? 2);
        if ($level < 1 || $level > 3) {
            $errors[] = __('cse::ui.panel.import.errors.level');
        }

        $url = $item['source_url'] ?? null;
        if ($url !== null && ! filter_var($url, FILTER_VALIDATE_URL)) {
            $errors[] = __('cse::ui.panel.import.errors.url');
        }

        $unknown = array_diff(array_keys($item), [...self::FIELDS, 'defaults']);
        if ($unknown !== []) {
            $errors[] = __('cse::ui.panel.import.errors.fields', ['fields' => implode(', ', $unknown)]);
        }

        $fingerprint = $topicSlug.'|'.self::normalise($text);
        $duplicate = $errors === [] && (isset($this->seen[$fingerprint]) || $this->existsAlready($topicSlug, $text));
        $this->seen[$fingerprint] = true;

        return [
            'data' => [
                'topic_slug' => $topicSlug,
                'kind' => $kind,
                'level' => $level,
                'question' => $text,
                'options' => $options,
                'answer' => $answer ?? 0,
                'explanation' => ($item['explanation'] ?? null) ? trim((string) $item['explanation']) : null,
                'exam' => $item['exam'] ?? null,
                'year' => isset($item['year']) ? (string) $item['year'] : null,
                'source' => $item['source'] ?? null,
                'source_url' => $url,
            ],
            'errors' => $errors,
            'duplicate' => $duplicate,
        ];
    }

    /**
     * @param  list<string>  $options
     */
    private function answerIndex(mixed $answer, array $options): ?int
    {
        if (is_int($answer) || (is_string($answer) && ctype_digit($answer))) {
            $index = (int) $answer;

            return $index >= 0 && $index < count($options) ? $index : null;
        }

        if (is_string($answer) && preg_match('/^[A-Fa-f]$/', trim($answer))) {
            $index = ord(strtoupper(trim($answer))) - 65;

            return $index < count($options) ? $index : null;
        }

        if (is_string($answer)) {
            $index = array_search(Str::lower(trim($answer)), array_map(fn (string $option): string => Str::lower($option), $options), true);

            return $index === false ? null : $index;
        }

        return null;
    }

    /**
     * @param  list<string>  $errors
     */
    private function topicSlug(string $topic, array &$errors): string
    {
        $key = Str::lower(trim($topic));

        if ($key === '') {
            $errors[] = __('cse::ui.panel.import.errors.topic_missing');

            return '';
        }

        if ($this->topics->has($key)) {
            return $this->topics[$key]->slug;
        }

        $slug = Str::slug($topic) ?: Str::lower(Str::random(8));

        if ($this->createTopics) {
            $this->newTopics[$slug] = ['slug' => $slug, 'name' => trim($topic)];

            return $slug;
        }

        $errors[] = __('cse::ui.panel.import.errors.topic', ['topic' => $topic]);

        return $slug;
    }

    /**
     * Whether the topic already has this question, ignoring case and spacing.
     */
    private function existsAlready(string $topicSlug, string $text): bool
    {
        $this->existing[$topicSlug] ??= Question::query()->where('topic_slug', $topicSlug)->pluck('question')
            ->mapWithKeys(fn (string $question): array => [self::normalise($question) => true])->all();

        return isset($this->existing[$topicSlug][self::normalise($text)]);
    }

    private static function normalise(string $text): string
    {
        return (string) Str::of($text)->lower()->squish();
    }
}
