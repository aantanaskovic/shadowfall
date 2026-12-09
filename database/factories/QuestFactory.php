<?php

namespace Database\Factories;

use App\Models\Game;
use App\Models\Quest;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Quest>
 */
class QuestFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->sentence(3);

        return [
            'game_id' => Game::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->optional()->paragraph(),
            'difficulty' => 'normal',
            'status' => 'active',
            'experience_reward' => 0,
            'gold_reward' => 0,
            'sort_order' => 0,
            'claimed_at' => null,
        ];
    }
}
