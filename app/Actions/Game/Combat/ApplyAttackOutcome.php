<?php

namespace App\Actions\Game\Combat;

use InvalidArgumentException;

class ApplyAttackOutcome
{
    private const MULTIPLIERS = [
        'critical_hit' => 2.0,
        'perfect_strike' => 1.5,
        'heavy_strike' => 1.25,
        'normal_hit' => 1.0,
        'awkward_attack' => 0.6,
        'deflected_attack' => 0.3,
        'miss' => 0.0,
    ];

    public function execute(int $baseDamage, string $outcome): int
    {
        if (! isset(self::MULTIPLIERS[$outcome])) {
            throw new InvalidArgumentException(
                "Unknown attack outcome: {$outcome}."
            );
        }

        if ($outcome === 'miss') {
            return 0;
        }

        return max(1, (int) round(
            $baseDamage * self::MULTIPLIERS[$outcome]
        ));
    }
}
