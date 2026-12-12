<?php

namespace Cse\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A lesson: lecture and teaching slides in Markdown, plus practice questions.
 */
class Lesson extends Model
{
    public $timestamps = false;

    protected $connection = 'cse';

    protected $table = 'cse_lessons';

    protected $fillable = ['subject', 'slug', 'title', 'lecture', 'slides', 'position'];

    /**
     * @return HasMany<LessonQuestion, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(LessonQuestion::class)->orderBy('position');
    }

    public function lectureHtml(): string
    {
        return $this->markdown((string) $this->lecture);
    }

    /**
     * The slides as [html, teacher note] pairs; slides are separated by a
     * line of three dashes and a "Note:" paragraph is the speaker's note.
     *
     * @return list<array{html: string, note: ?string}>
     */
    public function slideList(): array
    {
        return collect(preg_split('/^---\s*$/m', (string) $this->slides) ?: [])
            ->map(fn (string $slide): string => trim($slide))
            ->filter()
            ->map(function (string $slide): array {
                [$body, $note] = array_pad(preg_split('/^Note:\s*/m', $slide, 2) ?: [], 2, null);

                return ['html' => $this->markdown(trim((string) $body)), 'note' => $note ? trim(Str::inlineMarkdown(trim($note), ['html_input' => 'escape'])) : null];
            })
            ->values()
            ->all();
    }

    private function markdown(string $text): string
    {
        return Str::markdown($text, ['html_input' => 'escape', 'allow_unsafe_links' => false]);
    }
}
