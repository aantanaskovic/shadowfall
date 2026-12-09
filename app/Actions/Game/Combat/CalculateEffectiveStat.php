<?php

namespace App\Actions\Game\Combat;

use App\Models\EncounterEnemy;
use App\Models\Hero;
use InvalidArgumentException;

class CalculateEffectiveStat
{
    public function execute(
        Hero|EncounterEnemy $combatant,
        string $stat,
    ): int {
        if (! in_array($stat, ['attack', 'defense'], true)) {
            throw new InvalidArgumentException('Unsupported combat stat.');
        }

        $baseStat = $combatant->{$stat};

        $equipmentBonus = $combatant instanceof Hero
            ? $this->getEquipmentBonus($combatant, $stat)
            : 0;

        $effects = collect($combatant->ability_state['active_effects'])
            ->filter(
                fn(array $effect) => ($effect['stat'] ?? null) === $stat
                    && ($effect['duration'] === null || $effect['duration'] > 0)
            );

        $debuffAmount = $effects
            ->where('type', 'debuff')
            ->sum('amount');

        $modifierAmount = $effects
            ->where('type', 'stat_modifier')
            ->sum('amount');

        return max(
            0,
            $baseStat + $equipmentBonus + $modifierAmount - $debuffAmount,
        );
    }

    private function getEquipmentBonus(Hero $hero, string $stat): int
    {
        return match ($stat) {
            'attack' => match ($hero->equipped_weapon) {
                'iron-sword' => 2,
                'wardens-edge' => 4,
                'dreadfang' => 6,
                'soulreaper' => 10,
                default => 0,
            },

            'defense' => match ($hero->equipped_armor) {
                'leather-armor' => 1,
                'ironclad-armor' => 2,
                'dreadguard' => 3,
                'aegis-of-eternity' => 5,
                default => 0,
            },

            default => 0,
        };
    }
}
