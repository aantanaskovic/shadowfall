<?php

namespace Database\Factories;

use App\Models\Encounter;
use App\Models\EncounterEnemy;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EncounterEnemy> */
class EncounterEnemyFactory extends Factory
{
    public function definition(): array
    {
        $maxHealth = fake()->numberBetween(20, 100);

        return [
            'encounter_id' => Encounter::factory(),
            'enemy_key' => fake()->slug(),
            'name' => fake()->word(),
            'level' => 1,
            'max_health' => $maxHealth,
            'attack' => fake()->numberBetween(5, 15),
            'defense' => fake()->numberBetween(1, 5),
            'experience_reward' => 10,
            'gold_reward' => 5,
            'status' => 'alive',
            'sort_order' => 0,
        ];
    }
}
