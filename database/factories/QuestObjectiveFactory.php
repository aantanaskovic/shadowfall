<?php

namespace Database\Factories;

use App\Models\Quest;
use App\Models\QuestObjective;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuestObjective>
 */
class QuestObjectiveFactory extends Factory
{
    public function definition(): array
    {
        return [
            'quest_id' => Quest::factory(),
            'type' => 'defeat_enemy',
            'target_type' => null,
            'target_key' => 'cave_goblin',
            'required_quantity' => 1,
            'current_quantity' => 0,
            'sort_order' => 0,
        ];
    }
}
