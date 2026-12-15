<?php

namespace Cse\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A date to keep: an application deadline, written exam, viva, result or
 * admission window.
 */
class Event extends Model
{
    public const KINDS = ['deadline', 'exam', 'viva', 'result', 'admission', 'other'];

    protected $connection = 'cse';

    protected $table = 'cse_events';

    protected $fillable = ['title', 'university', 'kind', 'date', 'time', 'url', 'notes'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function daysLeft(?Carbon $today = null): int
    {
        return (int) ($today ?? today())->diffInDays($this->date, false);
    }
}
