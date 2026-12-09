<?php

namespace App\Actions\Game\Combat;

use App\Models\EncounterEnemy;
use App\Models\Hero;

class ProcessActiveEffects
{
    public function execute(Hero|EncounterEnemy $combatant): int
    {
        $abilityState = $combatant->ability_state;
        $activeEffects = [];
        $totalDamage = 0;

        foreach ($abilityState['active_effects'] as $effect) {
            if ($effect['type'] === 'damage_over_time') {
                $damage = min(
                    $combatant->current_health,
                    $effect['amount'],
                );

                $combatant->current_health -= $damage;
                $totalDamage += $damage;
            }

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

        $combatant->update([
            'current_health' => $combatant->current_health,
            'ability_state' => $abilityState,
        ]);

        return $totalDamage;
    }
}
