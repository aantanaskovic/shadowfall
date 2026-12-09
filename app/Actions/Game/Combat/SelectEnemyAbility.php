<?php

namespace App\Actions\Game\Combat;

use App\Models\EncounterEnemy;

class SelectEnemyAbility
{
    public function execute(
        EncounterEnemy $enemy,
        array $abilities,
        string $phase = 'normal',
    ): ?array {
        $activeAbilities = array_filter(
            $abilities,
            fn(array $ability) => $ability['type'] === 'active',
        );

        usort(
            $activeAbilities,
            fn(array $first, array $second) => $second['priority'] <=> $first['priority'],
        );

        foreach ($activeAbilities as $ability) {
            if (! app(CanUseAbility::class)->execute(
                $enemy,
                $ability,
                $phase,
            )) {
                continue;
            }

            if (random_int(1, 100) <= $ability['chance']) {
                return $ability;
            }
        }

        return null;
    }
}
