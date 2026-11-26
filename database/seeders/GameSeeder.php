<?php

namespace Database\Seeders;

use App\Models\Game;
use App\Models\Rank;
use Illuminate\Database\Seeder;

class GameSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            'Counter-Strike 2' => [
                'max' => 5,
                'ranks' => ['0-5k', '5-10k', '10-15k', '15-20k', '20-25k', '25-30k', '30k+'],
            ],
            'Valorant' => [
                'max' => 5,
                'ranks' => ['Iron', 'Bronze', 'Silver', 'Gold', 'Platinum', 'Diamond', 'Ascendant', 'Immortal', 'Radiant'],
            ],
            'League of Legends' => [
                'max' => 5,
                'ranks' => ['Iron', 'Bronze', 'Silver', 'Gold', 'Platinum', 'Emerald', 'Diamond', 'Master', 'Grandmaster', 'Challenger'],
            ],
            'Dota 2' => [
                'max' => 5,
                'ranks' => ['Herald', 'Guardian', 'Crusader', 'Archon', 'Legend', 'Ancient', 'Divine', 'Immortal'],
            ],
            'Rainbow Six Siege' => [
                'max' => 5,
                'ranks' => ['Copper', 'Bronze', 'Silver', 'Gold', 'Platinum', 'Emerald', 'Diamond', 'Champions'],
            ],
        ];

        foreach ($catalog as $gameName => $info) {
            $game = Game::updateOrCreate(
                ['name' => $gameName],
                ['max_party_size' => $info['max']]
            );

            foreach ($info['ranks'] as $index => $rankName) {
                Rank::updateOrCreate(
                    ['game_id' => $game->id, 'name' => $rankName],
                    ['weight' => $index + 1]
                );
            }
        }
    }
}
