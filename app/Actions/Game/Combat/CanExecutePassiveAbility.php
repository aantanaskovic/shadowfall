<?php

namespace App\Actions\Game\Combat;

use App\Models\EncounterEnemy;

class CanExecutePassiveAbility
{
    public function execute(
        EncounterEnemy $enemy,
        array $ability,
        string $phase,
    ): bool {
        if ($ability['type'] !== 'passive') {
            return false;
        }

        if (app(ManageAbilityCooldowns::class)->isOnCooldown($enemy, $ability['key'])) {
            return false;
        }

        $trigger = $ability['trigger'];

        return match ($trigger['type']) {
            'always' => $phase === 'encounter_start',
            'health_below' => $phase === 'start_of_turn'
                && $this->isHealthBelowThreshold(
                    $enemy,
                    $trigger['percentage'],
                ),
            'end_of_turn' => $phase === 'end_of_turn',
            default => false,
        };
    }

    private function isHealthBelowThreshold(
        EncounterEnemy $enemy,
        int|float $percentage,
    ): bool {
        $healthPercentage = (
            $enemy->current_health / $enemy->max_health
        ) * 100;

        return $healthPercentage < $percentage;
    }
}
