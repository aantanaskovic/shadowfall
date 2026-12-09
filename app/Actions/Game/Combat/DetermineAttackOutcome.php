<?php

namespace App\Actions\Game\Combat;

use InvalidArgumentException;

class DetermineAttackOutcome
{
    private const OUTCOMES = [
        'critical_hit' => [
            'damage_multiplier' => 2.0,
        ],
        'perfect_strike' => [
            'damage_multiplier' => 1.5,
        ],
        'heavy_strike' => [
            'damage_multiplier' => 1.25,
        ],
        'normal_hit' => [
            'damage_multiplier' => 1.0,
        ],
        'awkward_attack' => [
            'damage_multiplier' => 0.6,
        ],
        'deflected_attack' => [
            'damage_multiplier' => 0.3,
        ],
        'miss' => [
            'damage_multiplier' => 0.0,
        ],
    ];

    private const PROBABILITIES = [
        'critical_hit' => 10,
        'perfect_strike' => 10,
        'heavy_strike' => 15,
        'normal_hit' => 30,
        'awkward_attack' => 15,
        'deflected_attack' => 10,
        'miss' => 10,
    ];

    /**
     * @return array{outcome: string, damage_multiplier: float}
     */
    public function execute(int $roll): array
    {
        if ($roll < 1 || $roll > 100) {
            throw new InvalidArgumentException(
                'Attack roll must be between 1 and 100.'
            );
        }

        $cumulativeProbability = 0;

        foreach (self::PROBABILITIES as $outcome => $probability) {
            $cumulativeProbability += $probability;

            if ($roll <= $cumulativeProbability) {
                return [
                    'outcome' => $outcome,
                    'damage_multiplier' => self::OUTCOMES[$outcome]['damage_multiplier'],
                ];
            }
        }

        throw new InvalidArgumentException('Unable to determine attack outcome.');
    }
}
