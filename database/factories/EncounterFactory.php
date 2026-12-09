<?php

namespace Database\Factories;

use App\Models\Encounter;
use App\Models\TargetStage;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Encounter> */
class EncounterFactory extends Factory
{
    public function definition(): array
    {
        return [
            'target_stage_id' => TargetStage::factory(),
            'name' => fake()->words(2, true),
            'description' => fake()->sentence(),
            'x' => fake()->numberBetween(0, 100),
            'y' => fake()->numberBetween(0, 100),
            'sort_order' => 0,
            'status' => 'locked',
        ];
    }
}
