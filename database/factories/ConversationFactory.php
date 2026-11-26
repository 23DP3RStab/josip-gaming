<?php

namespace Database\Factories;

use App\Models\Conversation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Conversation>
 */
class ConversationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type' => Conversation::TYPE_LOBBY,
            'game_name' => 'Valorant',
            'status' => Conversation::STATUS_ACTIVE,
            'expires_at' => now()->addHours(Conversation::LOBBY_DURATION_HOURS),
        ];
    }

    public function group(string $name = 'Squad Chat'): static
    {
        return $this->state(fn () => [
            'type' => Conversation::TYPE_GROUP,
            'game_name' => $name,
            'expires_at' => null,
        ]);
    }

    public function privateChat(): static
    {
        return $this->state(fn () => [
            'type' => Conversation::TYPE_PRIVATE,
            'game_name' => null,
            'expires_at' => null,
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'expires_at' => now()->subHour(),
        ]);
    }
}
