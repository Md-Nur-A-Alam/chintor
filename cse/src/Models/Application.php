<?php

namespace Cse\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One of the owner's own applications for a post, with the stage it has
 * reached, the next step and a document checklist.
 */
class Application extends Model
{
    public const STAGES = ['planned', 'applied', 'written', 'viva', 'offer', 'closed'];

    /**
     * Papers most Bangladeshi university circulars ask for.
     */
    public const CHECKLIST = ['cv', 'cover_letter', 'certificates', 'transcripts', 'photo', 'nid', 'experience', 'publications', 'references', 'fee'];

    protected $connection = 'cse';

    protected $table = 'cse_applications';

    protected $fillable = ['job_id', 'university', 'post', 'stage', 'applied_on', 'next_step', 'next_date', 'checklist', 'notes'];

    protected function casts(): array
    {
        return [
            'applied_on' => 'date',
            'next_date' => 'date',
            'checklist' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Job, $this>
     */
    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    public function checklistDone(): int
    {
        return count(array_intersect(self::CHECKLIST, $this->checklist ?? []));
    }
}
