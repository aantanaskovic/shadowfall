<?php

namespace App\Actions\Game\Combat;

use App\Models\EncounterEnemy;
use App\Models\Hero;

class ManageAbilityCooldowns
{
    public function set(Hero|EncounterEnemy $combatant, string $abilityKey, int $cooldown): void
    {
        $abilityState = $combatant->ability_state;

        $abilityState['cooldowns'][$abilityKey] = $cooldown;

        $combatant->update([
            'ability_state' => $abilityState,
        ]);
    }

    public function isOnCooldown(Hero|EncounterEnemy $combatant, string $abilityKey): bool
    {
        return ($combatant->ability_state['cooldowns'][$abilityKey] ?? 0) > 0;
    }

    public function decrement(Hero|EncounterEnemy $combatant): void
    {
        $abilityState = $combatant->ability_state;

        foreach ($abilityState['cooldowns'] as $abilityKey => $cooldown) {
            $remainingCooldown = $cooldown - 1;

            if ($remainingCooldown <= 0) {
                unset($abilityState['cooldowns'][$abilityKey]);

                continue;
            }

            $abilityState['cooldowns'][$abilityKey] = $remainingCooldown;
        }

        $combatant->update([
            'ability_state' => $abilityState,
        ]);
    }
}
