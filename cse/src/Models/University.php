<?php

namespace Cse\Models;

use Cse\Database\Factories\UniversityFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A private university on CSE Pathway (chintor.com/cse): its CSE department,
 * careers page, usual hiring months and lecturer salary. Salaries without a
 * source are estimates (salary_min..salary_max); a reported figure wins.
 */
class University extends Model
{
    /** @use HasFactory<UniversityFactory> */
    use HasFactory;

    protected $connection = 'cse';

    protected static function newFactory(): UniversityFactory
    {
        return UniversityFactory::new();
    }

    protected $table = 'cse_universities';

    public const TIERS = [1, 2, 3];

    protected $fillable = [
        'slug', 'name', 'acronym', 'established', 'city', 'division', 'type', 'website',
        'lat', 'lng', 'location_approx', 'has_cse', 'tier', 'career_portal', 'website_reachable',
        'circular_channels', 'likely_windows', 'salary_reported', 'salary_reported_updated',
        'salary_min', 'salary_max', 'salary_note', 'salary_source', 'lecturer_mentions', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lng' => 'float',
            'location_approx' => 'boolean',
            'has_cse' => 'boolean',
            'tier' => 'integer',
            'website_reachable' => 'boolean',
            'circular_channels' => 'array',
            'likely_windows' => 'array',
            'salary_reported' => 'integer',
            'salary_min' => 'integer',
            'salary_max' => 'integer',
        ];
    }

    /**
     * Monthly lecturer pay used for sorting and charts: the reported figure,
     * else the midpoint of the estimated range.
     */
    public function typicalSalary(): ?int
    {
        if ($this->salary_reported) {
            return $this->salary_reported;
        }

        if ($this->salary_min && $this->salary_max) {
            return (int) round(($this->salary_min + $this->salary_max) / 2);
        }

        return null;
    }

    /**
     * Month numbers (1–12) in which the university usually recruits, read
     * from texts such as "Oct–Dec (for Spring intake)".
     *
     * @return list<int>
     */
    public function hiringMonths(): array
    {
        $months = [];

        foreach ($this->likely_windows ?? [] as $window) {
            array_push($months, ...self::monthsIn((string) $window));
        }

        return array_values(array_unique($months));
    }

    /**
     * @return list<int>
     */
    public static function monthsIn(string $text): array
    {
        $names = ['jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec'];

        if (! preg_match('/^([a-z]{3})[a-z]*(?:\s*[–-]\s*([a-z]{3}))?/iu', trim($text), $match)) {
            return [];
        }

        $start = array_search(strtolower($match[1]), $names, true);
        $end = isset($match[2]) ? array_search(strtolower($match[2]), $names, true) : $start;

        if ($start === false || $end === false) {
            return [];
        }

        $months = [];

        for ($month = $start; ; $month = ($month + 1) % 12) {
            $months[] = $month + 1;

            if ($month === $end) {
                break;
            }
        }

        return $months;
    }
}
