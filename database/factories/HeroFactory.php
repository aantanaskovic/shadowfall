<?php

namespace Database\Factories;

use App\Models\Game;
use App\Models\Hero;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Hero>
 */
class HeroFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'game_id' => Game::factory(),
            'level' => 1,
            'current_health' => 100,
            'max_health' => 100,
            'attack' => 10,
            'defense' => 5,
            'experience' => 0,
            'gold' => 0,
        ];
    }
}
