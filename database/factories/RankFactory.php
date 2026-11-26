<?php

namespace Database\Factories;

use App\Models\Game;
use App\Models\Rank;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rank>
 */
class RankFactory extends Factory
{
    public function definition(): array
    {
        return [
            'game_id' => Game::factory(),
            'name' => fake()->unique()->word(),
            'weight' => fake()->numberBetween(1, 10),
        ];
    }
}
