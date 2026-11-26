<?php

namespace Database\Factories;

use App\Models\Game;
use App\Models\GameAccount;
use App\Models\Rank;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GameAccount>
 */
class GameAccountFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'game_id' => Game::factory(),
            'rank_id' => fn (array $attributes) => Rank::factory()->create(['game_id' => $attributes['game_id']])->id,
            'in_game_name' => fake()->userName(),
        ];
    }
}
