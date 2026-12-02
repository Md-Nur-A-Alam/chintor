<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * How a book is bought: a printed copy sent by courier, or an e-book
 * read online / downloaded once the payment is verified.
 */
enum BookFormat: string
{
    use HasOptions;

    case Print = 'print';

    case Ebook = 'ebook';

    public function label(): string
    {
        return match ($this) {
            self::Print => 'হার্ড কপি',
            self::Ebook => 'ই-বুক',
        };
    }

    /**
     * Badge tone used by <x-badge>.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Print => 'neutral',
            self::Ebook => 'info',
        };
    }

    public function needsShipping(): bool
    {
        return $this === self::Print;
    }
}
