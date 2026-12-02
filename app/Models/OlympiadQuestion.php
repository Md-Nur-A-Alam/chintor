<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Support\OlympiadConcepts;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * A past BdMO question (Primary or Junior), shown in the Math Olympiad
 * guide. Questions are imported, not edited by hand: see
 * `php artisan chintor:import-olympiad`.
 *
 * The papers print no answers, so none are stored.
 */
class OlympiadQuestion extends Model
{
    use HasTranslations;

    public const CATEGORIES = ['primary', 'junior'];

    public const ROUNDS = ['selection', 'regional', 'divisional', 'national'];

    /**
     * Cached guide statistics; cleared whenever questions are imported.
     */
    public const STATS_CACHE_KEY = 'olympiad.stats';

    /**
     * Concept keys (main idea first) when loaded in bulk by the controller;
     * null means "not loaded", see concepts().
     *
     * @var list<string>|null
     */
    public ?array $conceptKeys = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'year',
        'category',
        'round',
        'set_key',
        'set_name',
        'paper_date',
        'number',
        'marks',
        'text_bn',
        'text_en',
        'figures',
        'main_concept',
        'area',
        'same_as',
        'note',
        'review',
    ];

    /**
     * Concept keys, main idea first.
     *
     * @return list<string>
     */
    public function concepts(): array
    {
        return $this->conceptKeys ??= DB::table('olympiad_question_concepts')
            ->where('olympiad_question_id', $this->id)
            ->orderByDesc('is_main')
            ->pluck('concept')
            ->all();
    }

    #[Scope]
    protected function withConcept(Builder $query, string $concept): void
    {
        $query->whereIn('id', DB::table('olympiad_question_concepts')->select('olympiad_question_id')->where('concept', $concept));
    }

    /**
     * Question text in the current language, falling back to the other one.
     */
    public function text(): string
    {
        return (string) (app()->getLocale() === 'en' ? ($this->text_en ?: $this->text_bn) : ($this->text_bn ?: $this->text_en));
    }

    /**
     * @return list<string> Public URLs of the question's figures.
     */
    public function figureUrls(): array
    {
        return array_map(fn (string $path): string => '/images/olympiad/'.ltrim(preg_replace('#^figures/#', '', $path), '/'), $this->figures ?? []);
    }

    public function areaName(): ?string
    {
        return $this->area ? OlympiadConcepts::areaName($this->area) : null;
    }

    protected function casts(): array
    {
        return [
            'set_name' => 'array',
            'figures' => 'array',
            'same_as' => 'array',
            'paper_date' => 'date',
            'year' => 'integer',
            'number' => 'integer',
            'marks' => 'integer',
        ];
    }
}
