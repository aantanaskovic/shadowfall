<?php

namespace App\Actions\Game\Combat;

use App\Models\EncounterEnemy;

class ExecutePassiveAbility
{
    public function execute(
        EncounterEnemy $enemy,
        array $ability,
    ): int {
        return match ($ability['effect']) {
            'heal' => $this->executeHeal($enemy, $ability),
            'buff' => $this->executeBuff($enemy, $ability),
        };
    }

    private function executeHeal(
        EncounterEnemy $enemy,
        array $ability,
    ): int {
        $healing = min(
            $ability['parameters']['amount'],
            $enemy->max_health - $enemy->current_health,
        );

        if ($healing <= 0) {
            return 0;
        }

        $enemy->current_health += $healing;
        $enemy->save();

        return $healing;
    }

    private function executeBuff(
        EncounterEnemy $enemy,
        array $ability,
    ): int {
        app(ManageActiveEffects::class)->add($enemy, [
            'key' => $ability['key'],
            'type' => 'stat_modifier',
            'stat' => $ability['parameters']['stat'],
            'amount' => $ability['parameters']['amount'],
            'duration' => null,
            'source' => $enemy->enemy_key,
            'trigger' => $ability['trigger'],
        ]);

        return 0;
    }
}
