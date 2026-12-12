<?php

namespace Cse\Database\Factories;

use Cse\Models\University;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<University>
 */
class UniversityFactory extends Factory
{
    /**
     * @var class-string<University>
     */
    protected $model = University::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $acronym = strtoupper(fake()->unique()->lexify('???U'));

        return [
            'slug' => strtolower($acronym),
            'name' => fake()->company().' University',
            'acronym' => $acronym,
            'established' => (string) fake()->numberBetween(1992, 2020),
            'city' => 'Dhaka',
            'division' => 'Dhaka',
            'type' => 'Private',
            'website' => fake()->url(),
            'has_cse' => true,
            'tier' => fake()->numberBetween(1, 3),
            'career_portal' => fake()->url(),
            'circular_channels' => ['Careers page'],
            'likely_windows' => ['Oct–Dec (for Spring intake)'],
            'salary_min' => 35000,
            'salary_max' => 45000,
        ];
    }
}
