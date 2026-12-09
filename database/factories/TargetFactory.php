<?php

namespace Database\Factories;

use App\Models\Game;
use App\Models\Target;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Target> */
class TargetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'game_id' => Game::factory(),
            'name' => fake()->unique()->words(2, true),
            'slug' => fake()->unique()->slug(),
            'description' => fake()->sentence(),
            'type' => 'forest',
            'x' => fake()->numberBetween(0, 100),
            'y' => fake()->numberBetween(0, 100),
            'difficulty' => 'normal',
            'status' => 'locked',
            'sort_order' => 0,
            'experience_reward' => 0,
            'gold_reward' => 0,
        ];
    }
}
