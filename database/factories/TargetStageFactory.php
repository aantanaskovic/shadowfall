<?php

namespace Database\Factories;

use App\Models\Target;
use App\Models\TargetStage;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TargetStage> */
class TargetStageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'target_id' => Target::factory(),
            'name' => fake()->words(2, true),
            'description' => fake()->sentence(),
            'sort_order' => 0,
            'status' => 'locked',
        ];
    }
}
