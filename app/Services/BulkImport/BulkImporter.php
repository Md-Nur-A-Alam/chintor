<?php

namespace App\Services\BulkImport;

use App\Models\LearningTopic;

/**
 * One kind of bulk import (videos, questions, books). The runner calls
 * prepare() once, then handle() per row; handle() either saves the row or
 * throws RowRejected. With $dryRun it validates and records duplicates but
 * saves nothing.
 */
abstract class BulkImporter
{
    abstract public function key(): string;

    abstract public function label(): string;

    abstract public function permission(): string;

    /**
     * @return array<string, string> Column name => help text shown on the page.
     */
    abstract public function columns(): array;

    /**
     * @return list<array<string, string>> Example rows for the sample file.
     */
    abstract public function sampleRows(): array;

    /**
     * Load whatever lookups handle() needs (existing keys, subjects…).
     */
    public function prepare(): void {}

    /**
     * @param  array<string, string>  $row
     *
     * @throws RowRejected
     */
    abstract public function handle(array $row, bool $dryRun): void;

    /**
     * @var array<string, array{id: int, parent: ?int, names: list<string>}>|null
     */
    private ?array $topicIndex = null;

    /**
     * Resolve a subject (and optional topic) typed as slug or Bangla/English name.
     *
     * @return array{0: int, 1: ?int} Subject id, topic id.
     *
     * @throws RowRejected
     */
    protected function resolveSubjectAndTopic(string $subjectText, string $topicText): array
    {
        $this->topicIndex ??= LearningTopic::query()->get()->mapWithKeys(fn (LearningTopic $topic): array => [
            (string) $topic->id => ['id' => $topic->id, 'parent' => $topic->parent_id, 'names' => array_values(array_filter(array_map(
                fn (mixed $name): string => mb_strtolower(trim((string) $name)),
                [$topic->slug, $topic->translate('name', 'bn'), $topic->translate('name', 'en')],
            )))],
        ])->all();

        $subject = $this->findTopic($subjectText, null);

        if ($subject === null) {
            throw new RowRejected("বিষয় “{$subjectText}” পাওয়া যায়নি। “বিষয় ও টপিক” পেজের নামের সাথে হুবহু মেলান।");
        }

        if ($topicText === '') {
            return [$subject, null];
        }

        $topic = $this->findTopic($topicText, $subject);

        if ($topic === null) {
            throw new RowRejected("টপিক “{$topicText}” এই বিষয়ের ভেতরে পাওয়া যায়নি।");
        }

        return [$subject, $topic];
    }

    private function findTopic(string $text, ?int $parent): ?int
    {
        $needle = mb_strtolower(trim($text));

        foreach ($this->topicIndex ?? [] as $entry) {
            if ($entry['parent'] === $parent && in_array($needle, $entry['names'], true)) {
                return $entry['id'];
            }
        }

        return null;
    }

    /**
     * @var list<string>
     */
    private array $warnings = [];

    /**
     * Note a problem that does not stop the row from being saved.
     */
    protected function warn(string $message): void
    {
        $this->warnings[] = $message;
    }

    /**
     * @return list<string> Warnings raised by the last handle() call.
     */
    public function takeWarnings(): array
    {
        return tap($this->warnings, fn () => $this->warnings = []);
    }

    protected function truthy(string $value, bool $default): bool
    {
        $value = mb_strtolower(trim($value));

        if ($value === '') {
            return $default;
        }

        return in_array($value, ['1', 'yes', 'true', 'y', 'হ্যাঁ', 'হ্যা', 'হাঁ'], true);
    }
}
