<?php

namespace Cse\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * An M.Sc. in CSE programme (BUET, KUET, CUET, RUET). The long, nested
 * parts live in `details`: cseDivisions, intakes, pattern, pastCycles,
 * nextExpected ({semester, window "from/to", confidence, basis}),
 * eligibility, selection, seats, duration, costEstimate {min, max, basis},
 * funding and tips.
 */
class MastersProgram extends Model
{
    protected $connection = 'cse';

    protected $table = 'cse_masters';

    protected $fillable = [
        'slug', 'name', 'acronym', 'city', 'lat', 'lng', 'portal', 'dept_page', 'program',
        'difficulty', 'application_fee', 'details', 'position',
    ];

    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lng' => 'float',
            'difficulty' => 'integer',
            'application_fee' => 'integer',
            'details' => 'array',
        ];
    }

    /**
     * @return list<string>
     */
    public function detailList(string $key): array
    {
        return array_values(array_filter((array) ($this->details[$key] ?? []), is_string(...)));
    }

    /**
     * Expected application windows with their dates parsed.
     *
     * @return list<array{semester: string, start: ?Carbon, end: ?Carbon, confidence: string, basis: string}>
     */
    public function expectedWindows(): array
    {
        return array_map(function (array $next): array {
            [$from, $to] = array_pad(explode('/', (string) ($next['window'] ?? '')), 2, null);

            return [
                'semester' => (string) ($next['semester'] ?? ''),
                'start' => $from ? Carbon::parse($from) : null,
                'end' => ($to ?? $from) ? Carbon::parse($to ?? $from) : null,
                'confidence' => (string) ($next['confidence'] ?? 'low'),
                'basis' => (string) ($next['basis'] ?? ''),
            ];
        }, array_values((array) ($this->details['nextExpected'] ?? [])));
    }
}
