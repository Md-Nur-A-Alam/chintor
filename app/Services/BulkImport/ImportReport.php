<?php

namespace App\Services\BulkImport;

/**
 * Outcome of one bulk import: how many rows went in and, for every row
 * that did not, which row and why.
 */
class ImportReport
{
    public int $created = 0;

    /**
     * @var list<array{row: int, duplicate: bool, message: string}>
     */
    public array $rejected = [];

    /**
     * @var list<array{row: int, message: string}>
     */
    public array $warnings = [];

    public function __construct(public readonly bool $dryRun = false) {}

    public function reject(int $row, RowRejected $reason): void
    {
        $this->rejected[] = ['row' => $row, 'duplicate' => $reason->duplicate, 'message' => $reason->getMessage()];
    }

    public function warn(int $row, string $message): void
    {
        $this->warnings[] = ['row' => $row, 'message' => $message];
    }

    public function total(): int
    {
        return $this->created + count($this->rejected);
    }

    public function duplicateCount(): int
    {
        return count(array_filter($this->rejected, fn (array $item): bool => $item['duplicate']));
    }

    public function errorCount(): int
    {
        return count($this->rejected) - $this->duplicateCount();
    }
}
