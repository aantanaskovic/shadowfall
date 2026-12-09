<?php

namespace App\Actions\Game\Combat;

use App\Models\EncounterEnemy;
use App\Models\Hero;

class ManageActiveEffects
{
    public function add(Hero|EncounterEnemy $combatant, array $effect): void
    {
        $abilityState = $combatant->ability_state;
        $activeEffects = $abilityState['active_effects'];

        foreach ($activeEffects as $index => $activeEffect) {
            if ($activeEffect['key'] !== $effect['key']) {
                continue;
            }

            $currentStrength = $activeEffect['amount'] ?? 0;
            $newStrength = $effect['amount'] ?? 0;

            if ($newStrength < $currentStrength) {
                return;
            }

            $activeEffects[$index] = $effect;
            $abilityState['active_effects'] = $activeEffects;

            $combatant->update([
                'ability_state' => $abilityState,
            ]);

            return;
        }

        $activeEffects[] = $effect;
        $abilityState['active_effects'] = $activeEffects;

        $combatant->update([
            'ability_state' => $abilityState,
        ]);
    }

    public function decrement(Hero|EncounterEnemy $combatant): void
    {
        $abilityState = $combatant->ability_state;
        $activeEffects = [];

        foreach ($abilityState['active_effects'] as $effect) {
            if ($effect['duration'] === null) {
                $activeEffects[] = $effect;
                continue;
            }

            $effect['duration']--;

            if ($effect['duration'] > 0) {
                $activeEffects[] = $effect;
            }
        }

        $abilityState['active_effects'] = $activeEffects;

        $combatant->update(['ability_state' => $abilityState]);
    }
}
