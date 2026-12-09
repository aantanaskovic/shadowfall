<?php

namespace App\Actions\Game\Combat;

use App\Models\EncounterEnemy;
use App\Models\Hero;

class CanUseAbility
{
    public function execute(
        Hero|EncounterEnemy $combatant,
        array $ability,
        string $phase = 'normal',
    ): bool {
        if ($ability['type'] !== 'active') {
            return false;
        }

        if (app(ManageAbilityCooldowns::class)->isOnCooldown(
            $combatant,
            $ability['key'],
        )) {
            return false;
        }

        $trigger = $ability['trigger'];

        return match ($trigger['type']) {
            'always' => true,
            'health_below' => $this->isHealthBelowThreshold(
                $combatant,
                $trigger['percentage'],
            ),
            'end_of_turn' => $phase === 'end_of_turn',
            default => false,
        };
    }

    private function isHealthBelowThreshold(
        Hero|EncounterEnemy $combatant,
        int|float $percentage,
    ): bool {
        $healthPercentage = (
            $combatant->current_health / $combatant->max_health
        ) * 100;

        return $healthPercentage < $percentage;
    }
}
