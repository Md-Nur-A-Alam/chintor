<?php

namespace Cse\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One answer the owner gave: a question-bank MCQ ("bank") or a lesson
 * practice question ("lesson"), right or wrong, and when.
 */
class Attempt extends Model
{
    public const TYPES = ['bank', 'lesson'];

    public const MODES = ['practice', 'review', 'exam'];

    public $timestamps = false;

    protected $connection = 'cse';

    protected $table = 'cse_attempts';

    protected $fillable = ['admin_id', 'question_type', 'question_id', 'topic_slug', 'correct', 'mode', 'answered_at'];

    protected function casts(): array
    {
        return [
            'correct' => 'boolean',
            'answered_at' => 'datetime',
        ];
    }
}
