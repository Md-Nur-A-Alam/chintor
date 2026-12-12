<?php

namespace Cse\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * One multiple-choice question. `kind` is curated (written by hand),
 * generated (a worked drill with random numbers) or past (a real exam
 * question, with `exam` and `year`); `answer` is the index in `options`.
 */
class Question extends Model
{
    public const KINDS = ['curated', 'generated', 'past'];

    public $timestamps = false;

    protected $connection = 'cse';

    protected $table = 'cse_questions';

    protected $fillable = ['topic_slug', 'kind', 'level', 'question', 'options', 'answer', 'explanation', 'exam', 'year', 'source', 'source_url'];

    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'answer' => 'integer',
            'options' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Topic, $this>
     */
    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class, 'topic_slug', 'slug');
    }

    public function questionHtml(): string
    {
        return $this->markdown($this->question);
    }

    public function optionHtml(int $index): string
    {
        return Str::inlineMarkdown((string) ($this->options[$index] ?? ''), ['html_input' => 'escape', 'allow_unsafe_links' => false]);
    }

    public function explanationHtml(): string
    {
        return $this->markdown((string) $this->explanation);
    }

    private function markdown(string $text): string
    {
        return Str::markdown($text, ['html_input' => 'escape', 'allow_unsafe_links' => false]);
    }
}
