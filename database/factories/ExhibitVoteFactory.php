<?php

namespace Database\Factories;

use App\Models\ExhibitVote;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExhibitVote>
 */
class ExhibitVoteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'year' => fake()->unique()->numberBetween(2006, 2046),
            'count' => fake()->numberBetween(0, 50),
        ];
    }
}
