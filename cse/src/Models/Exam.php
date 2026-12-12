<?php

namespace Cse\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A mock exam: questions drawn by topic weight, a time limit, optional
 * negative marking, and once submitted the answers and the score.
 */
class Exam extends Model
{
    public const SIZES = [25, 50, 100];

    public const NEGATIVE = ['0', '0.25', '0.5'];

    public const SOURCES = ['real' => ['curated', 'past'], 'past' => ['past'], 'all' => ['curated', 'past', 'generated']];

    public $timestamps = false;

    protected $connection = 'cse';

    protected $table = 'cse_exams';

    protected $fillable = ['admin_id', 'settings', 'questions', 'answers', 'correct', 'wrong', 'score', 'started_at', 'ends_at', 'finished_at'];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'questions' => 'array',
            'answers' => 'array',
            'score' => 'float',
            'started_at' => 'datetime',
            'ends_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function isFinished(): bool
    {
        return $this->finished_at !== null;
    }

    /**
     * Score as a share of the full marks (one mark per question).
     */
    public function percent(): int
    {
        return (int) round(max(0, (float) $this->score) / max(1, count($this->questions)) * 100);
    }
}
