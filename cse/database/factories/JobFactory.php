<?php

namespace Cse\Database\Factories;

use Cse\Models\Job;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Job>
 */
class JobFactory extends Factory
{
    /**
     * @var class-string<Job>
     */
    protected $model = Job::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->slug(3),
            'university' => fake()->company().' University',
            'title' => 'Lecturer, Department of CSE',
            'department' => 'CSE',
            'relevance' => 'cse',
            'employment' => 'Full-time',
            'deadline' => today()->addDays(10),
            'requirements' => ['B.Sc. in CSE with a CGPA of at least 3.50'],
            'salary' => 'Negotiable',
            'url' => fake()->url(),
        ];
    }
}
