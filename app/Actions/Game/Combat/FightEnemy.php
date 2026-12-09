<?php

namespace App\Actions\Game\Combat;

use App\Models\Hero;
use InvalidArgumentException;

class FightEnemy
{
    public function __construct(
        private readonly CalculateDamage $calculateDamage,
        private readonly DetermineAttackOutcome $determineAttackOutcome,
        private readonly ApplyAttackOutcome $applyAttackOutcome,
        private readonly AttackRoll $attackRoll,
    ) {}

    /**
     * @param array{
     *     name: string,
     *     current_health: int,
     *     max_health: int,
     *     attack: int,
     *     defense: int
     * } $enemy
     * @return array{
     *     outcome: string,
     *     hero: array<string, int|string>,
     *     enemy: array<string, int|string>,
     *     rounds: array<int, array{attacker: string, outcome: string, damage: int}>
     * }
     */
    public function execute(
        Hero $hero,
        array $enemy,
    ): array {
        foreach (['name', 'current_health', 'max_health', 'attack', 'defense'] as $key) {
            if (! array_key_exists($key, $enemy)) {
                throw new InvalidArgumentException(
                    "Missing enemy attribute: {$key}."
                );
            }
        }

        $rounds = [];
        $outcome = 'ongoing';

        if ($enemy['current_health'] <= 0) {
            $outcome = 'victory';
        } elseif ($hero->current_health <= 0) {
            $hero->current_health = 1;
            $outcome = 'defeat';
        } else {
            // Hero attack.
            $attack = $this->executeAttack(
                $hero->attack,
                $enemy['defense'],
            );

            $enemy['current_health'] = max(
                0,
                $enemy['current_health'] - $attack['damage'],
            );

            $rounds[] = [
                'attacker' => 'hero',
                'outcome' => $attack['outcome'],
                'damage' => $attack['damage'],
            ];

            // Enemy counterattack only if it survives.
            if ($enemy['current_health'] === 0) {
                $outcome = 'victory';
            } else {
                $attack = $this->executeAttack(
                    $enemy['attack'],
                    $hero->defense,
                );

                $hero->current_health = max(
                    0,
                    $hero->current_health - $attack['damage'],
                );

                $rounds[] = [
                    'attacker' => 'enemy',
                    'outcome' => $attack['outcome'],
                    'damage' => $attack['damage'],
                ];

                if ($hero->current_health === 0) {
                    $hero->current_health = 1;
                    $outcome = 'defeat';
                }
            }
        }

        $hero->save();

        return [
            'outcome' => $outcome,
            'hero' => [
                'current_health' => $hero->current_health,
                'max_health' => $hero->max_health,
                'attack' => $hero->attack,
                'defense' => $hero->defense,
            ],
            'enemy' => $enemy,
            'rounds' => $rounds,
        ];
    }

    /**
     * @return array{outcome: string, damage: int}
     */
    private function executeAttack(
        int $attack,
        int $defense,
    ): array {
        $roll = $this->attackRoll->execute();

        $attackOutcome = $this->determineAttackOutcome->execute($roll);

        $baseDamage = $this->calculateDamage->execute(
            $attack,
            $defense,
        );

        return [
            'outcome' => $attackOutcome['outcome'],
            'damage' => $this->applyAttackOutcome->execute(
                $baseDamage,
                $attackOutcome['outcome'],
            ),
        ];
    }
}
