<?php

namespace App\Support;

use App\Models\OlympiadQuestion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * The question bank's filters, read from the query string so a filtered
 * list can be shared. Every list filter takes several values (any of them
 * matches); topics can instead be required all together (match=all).
 *
 * Repeated questions (the same problem printed in several regional sets)
 * are shown once unless repeats=1, the first one in the current order
 * standing in for the rest.
 */
class OlympiadQuestionSearch
{
    public const SORTS = ['new', 'old', 'number'];

    /**
     * A question whose text a person has read or compared with the page.
     */
    public const UNCHECKED_REVIEW = 'auto-extracted, automated checks only';

    /**
     * @param  list<string>  $categories
     * @param  list<int>  $years
     * @param  list<string>  $rounds
     * @param  list<string>  $areas
     * @param  list<string>  $topics
     * @param  list<string>  $codes
     */
    public function __construct(
        public array $categories = [],
        public array $years = [],
        public array $rounds = [],
        public array $areas = [],
        public array $topics = [],
        public bool $matchAll = false,
        public ?string $set = null,
        public bool $figures = false,
        public bool $checked = false,
        public bool $repeats = false,
        public array $codes = [],
        public ?string $text = null,
        public string $sort = 'new',
    ) {}

    public static function fromRequest(Request $request): self
    {
        $list = fn (string $key): array => array_values(array_unique(array_filter(
            array_map('strval', Arr::wrap($request->query($key))),
            fn (string $value): bool => $value !== '',
        )));

        return new self(
            categories: array_values(array_intersect($list('category'), OlympiadQuestion::CATEGORIES)),
            years: array_values(array_filter(array_map('intval', $list('year')), fn (int $year): bool => $year >= 2000 && $year <= 2100)),
            rounds: array_values(array_intersect($list('round'), OlympiadQuestion::ROUNDS)),
            areas: array_values(array_intersect($list('area'), array_keys(OlympiadConcepts::AREAS))),
            topics: array_values(array_filter($list('topic'), fn (string $topic): bool => OlympiadConcepts::exists($topic))),
            matchAll: $request->query('match') === 'all',
            set: preg_match('/^[a-z0-9-]{1,60}$/', (string) $request->query('set')) ? (string) $request->query('set') : null,
            figures: $request->boolean('figures'),
            checked: $request->boolean('checked'),
            repeats: $request->boolean('repeats'),
            codes: array_slice(array_values(array_filter($list('code'), fn (string $code): bool => (bool) preg_match('/^[a-z0-9-]{1,80}$/', $code))), 0, 40),
            text: trim((string) $request->query('q')) ?: null,
            sort: in_array($request->query('sort'), self::SORTS, true) ? (string) $request->query('sort') : 'new',
        );
    }

    /**
     * How many filters narrow the list (sort and the repeats switch do not).
     */
    public function activeCount(): int
    {
        return count($this->categories) + count($this->years) + count($this->rounds) + count($this->areas)
            + count($this->topics) + count($this->codes) + (int) ($this->set !== null) + (int) $this->figures
            + (int) $this->checked + (int) ($this->text !== null);
    }

    /**
     * The filtered query in display order.
     *
     * @param  list<string>  $skip  Filters to leave out (e.g. 'topic', 'year' for the analysis counts).
     * @return Builder<OlympiadQuestion>
     */
    public function query(array $skip = []): Builder
    {
        $topics = $this->topics;

        return OlympiadQuestion::query()
            ->when($this->categories, fn (Builder $query, array $values) => $query->whereIn('category', $values))
            ->when($this->years && ! in_array('year', $skip, true), fn (Builder $query) => $query->whereIn('year', $this->years))
            ->when($this->rounds, fn (Builder $query, array $values) => $query->whereIn('round', $values))
            ->when($this->areas, fn (Builder $query, array $values) => $query->whereIn('area', $values))
            ->when($this->set, fn (Builder $query, string $set) => $query->where('set_key', $set))
            ->when($this->figures, fn (Builder $query) => $query->whereJsonLength('figures', '>', 0))
            ->when($this->checked, fn (Builder $query) => $query->where('review', '!=', self::UNCHECKED_REVIEW))
            ->when($this->codes, fn (Builder $query, array $codes) => $query->whereIn('code', $codes))
            ->when($this->text, fn (Builder $query, string $text) => $query->where(fn (Builder $query) => $query
                ->where('text_bn', 'like', "%{$text}%")
                ->orWhere('text_en', 'like', "%{$text}%")))
            ->when($topics && ! in_array('topic', $skip, true), function (Builder $query) use ($topics): void {
                if ($this->matchAll) {
                    foreach ($topics as $topic) {
                        $query->withConcept($topic);
                    }

                    return;
                }

                $query->whereIn('id', DB::table('olympiad_question_concepts')->select('olympiad_question_id')->whereIn('concept', $topics));
            })
            ->tap(fn (Builder $query) => $this->order($query));
    }

    /**
     * Ids to show, in display order, with repeated questions merged unless
     * repeats were asked for.
     *
     * @param  list<string>  $skip
     * @return list<int>
     */
    public function ids(array $skip = []): array
    {
        $rows = $this->query($skip)->get(['id', 'code', 'same_as']);

        if ($this->repeats) {
            return $rows->modelKeys();
        }

        $seen = [];
        $ids = [];

        foreach ($rows as $row) {
            if (isset($seen[$row->code])) {
                continue;
            }

            $ids[] = $row->id;
            $seen[$row->code] = true;

            foreach ($row->same_as ?? [] as $twin) {
                $seen[$twin] = true;
            }
        }

        return $ids;
    }

    /**
     * The query string for these filters with one value changed: null
     * removes a key, a list value replaces it.
     *
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    public function params(array $changes = []): array
    {
        $params = array_filter([
            'category' => $this->categories,
            'year' => $this->years,
            'round' => $this->rounds,
            'area' => $this->areas,
            'topic' => $this->topics,
            'match' => $this->matchAll ? 'all' : null,
            'set' => $this->set,
            'figures' => $this->figures ? 1 : null,
            'checked' => $this->checked ? 1 : null,
            'repeats' => $this->repeats ? 1 : null,
            'code' => $this->codes,
            'q' => $this->text,
            'sort' => $this->sort !== 'new' ? $this->sort : null,
        ], fn ($value): bool => $value !== null && $value !== []);

        foreach ($changes as $key => $value) {
            if ($value === null || $value === []) {
                unset($params[$key]);
            } else {
                $params[$key] = $value;
            }
        }

        return $params;
    }

    /**
     * Query string with one value of a list filter taken out.
     *
     * @return array<string, mixed>
     */
    public function without(string $key, string|int|null $value = null): array
    {
        $current = $this->params()[$key] ?? null;

        if ($value === null || ! is_array($current)) {
            return $this->params([$key => null]);
        }

        return $this->params([$key => array_values(array_filter($current, fn ($item): bool => (string) $item !== (string) $value))]);
    }

    /**
     * @param  Builder<OlympiadQuestion>  $query
     */
    private function order(Builder $query): void
    {
        $roundOrder = "case round when 'national' then 0 when 'divisional' then 1 when 'regional' then 2 else 3 end";

        match ($this->sort) {
            'old' => $query->orderBy('year')->orderBy('category')->orderByRaw($roundOrder),
            'number' => $query->orderBy('number')->orderByDesc('year')->orderBy('category'),
            default => $query->orderByDesc('year')->orderBy('category')->orderByRaw($roundOrder),
        };

        $query->orderBy('set_key')->orderBy('number')->orderBy('id');
    }
}
