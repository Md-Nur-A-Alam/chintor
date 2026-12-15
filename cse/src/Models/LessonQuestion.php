<?php

namespace Cse\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A practice question of a lesson. `type` is one of TYPES; `answer` is an
 * option index (mcq), a boolean (truefalse) or the model answer text.
 */
class LessonQuestion extends Model
{
    public const TYPES = ['mcq', 'truefalse', 'short', 'written', 'numerical', 'output', 'viva', 'demo'];

    public $timestamps = false;

    protected $connection = 'cse';

    protected $table = 'cse_lesson_questions';

    protected $fillable = ['lesson_id', 'ref', 'type', 'level', 'marks', 'question', 'options', 'answer', 'explanation', 'position'];

    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'marks' => 'integer',
            'options' => 'array',
            'answer' => 'json',
        ];
    }

    /**
     * @return BelongsTo<Lesson, $this>
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function isChoice(): bool
    {
        return in_array($this->type, ['mcq', 'truefalse'], true);
    }

    /**
     * The option labels: the options of an mcq, or True and False.
     *
     * @return list<string>
     */
    public function choices(): array
    {
        return $this->type === 'truefalse' ? ['True', 'False'] : array_map('strval', $this->options ?? []);
    }

    /**
     * Index of the right choice (True is 0, False is 1).
     */
    public function answerIndex(): int
    {
        return $this->type === 'truefalse' ? ($this->answer ? 0 : 1) : (int) $this->answer;
    }

    public function questionHtml(): string
    {
        return $this->markdown($this->question);
    }

    public function choiceHtml(int $index): string
    {
        return Str::inlineMarkdown($this->choices()[$index] ?? '', ['html_input' => 'escape', 'allow_unsafe_links' => false]);
    }

    public function answerHtml(): string
    {
        return $this->markdown($this->isChoice() ? (string) $this->explanation : (string) $this->answer);
    }

    private function markdown(string $text): string
    {
        return Str::markdown($text, ['html_input' => 'escape', 'allow_unsafe_links' => false]);
    }
}
