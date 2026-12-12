<?php

namespace Cse\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A question in the spaced-repetition queue. A wrong answer puts it in box
 * 1; each right answer on its due day moves it up a box, and after box 4 it
 * leaves the queue.
 */
class Review extends Model
{
    /**
     * Days until the next review, by box.
     */
    public const BOX_DAYS = [1 => 1, 2 => 3, 3 => 7, 4 => 21];

    protected $connection = 'cse';

    protected $table = 'cse_reviews';

    protected $fillable = ['admin_id', 'question_type', 'question_id', 'topic_slug', 'box', 'due_on'];

    protected function casts(): array
    {
        return [
            'due_on' => 'date',
        ];
    }
}
