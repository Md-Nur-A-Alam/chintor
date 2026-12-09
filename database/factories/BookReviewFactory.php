<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\BookReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookReview>
 */
class BookReviewFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'user_id' => User::factory()->customer(),
            'rating' => fake()->numberBetween(3, 5),
            'body' => 'বইটা পড়ে অনেক কিছু শিখলাম।',
        ];
    }
}
