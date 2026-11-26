<?php

namespace Database\Factories;

use App\Models\Conversation;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reporter_id' => User::factory(),
            'reported_id' => User::factory(),
            'conversation_id' => Conversation::factory(),
            'reason' => fake()->sentence(4),
            'details' => fake()->optional()->sentence(),
            'status' => Report::STATUS_PENDING,
        ];
    }
}
