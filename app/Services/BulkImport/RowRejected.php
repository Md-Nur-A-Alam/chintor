<?php

namespace App\Services\BulkImport;

use RuntimeException;

/**
 * Thrown by an importer to reject one row. Duplicates are reported
 * separately from mistakes so the admin can tell them apart.
 */
class RowRejected extends RuntimeException
{
    public function __construct(string $message, public readonly bool $duplicate = false)
    {
        parent::__construct($message);
    }

    public static function duplicate(string $message): self
    {
        return new self($message, true);
    }
}
