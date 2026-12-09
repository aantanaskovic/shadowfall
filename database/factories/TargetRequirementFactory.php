<?php

namespace Database\Factories;

use App\Models\Target;
use App\Models\TargetRequirement;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TargetRequirement> */
class TargetRequirementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'target_id' => Target::factory(),
            'type' => 'item_owned',
            'required_target_id' => null,
            'required_item_key' => 'ancient-key',
            'quantity' => 1,
        ];
    }
}
