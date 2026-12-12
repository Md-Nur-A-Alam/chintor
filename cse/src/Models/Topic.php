<?php

namespace Cse\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A question-bank subject with its lecture (Markdown) and questions.
 */
class Topic extends Model
{
    public $timestamps = false;

    protected $connection = 'cse';

    protected $table = 'cse_topics';

    protected $fillable = ['slug', 'name', 'name_bn', 'weight', 'summary', 'lecture', 'position'];

    /**
     * @return HasMany<Question, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'topic_slug', 'slug');
    }

    public function displayName(): string
    {
        return app()->getLocale() === 'bn' && $this->name_bn ? $this->name_bn : $this->name;
    }

    public function lectureHtml(): string
    {
        return Str::markdown((string) $this->lecture, ['html_input' => 'escape', 'allow_unsafe_links' => false]);
    }
}
