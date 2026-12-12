<?php

namespace Cse\Models;

use Cse\Database\Factories\JobFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * An open lecturer post on CSE Pathway, with its deadline and circular.
 */
class Job extends Model
{
    /** @use HasFactory<JobFactory> */
    use HasFactory;

    protected $connection = 'cse';

    protected static function newFactory(): JobFactory
    {
        return JobFactory::new();
    }

    protected $table = 'cse_jobs';

    public const RELEVANCE = ['cse', 'related', 'cse-senior'];

    protected $fillable = [
        'slug', 'university_slug', 'university', 'title', 'department', 'relevance', 'employment',
        'posted_on', 'deadline', 'deadline_note', 'requirements', 'salary', 'url', 'source', 'application_status',
    ];

    protected function casts(): array
    {
        return [
            'posted_on' => 'date',
            'deadline' => 'date',
            'requirements' => 'array',
        ];
    }

    /**
     * Days from today to the deadline (negative once closed), or null when
     * the post shows no deadline.
     */
    public function daysLeft(?Carbon $today = null): ?int
    {
        if (! $this->deadline) {
            return null;
        }

        return (int) ($today ?? today())->diffInDays($this->deadline, false);
    }

    public function isOpen(?Carbon $today = null): bool
    {
        $daysLeft = $this->daysLeft($today);

        return $daysLeft === null || $daysLeft >= 0;
    }
}
