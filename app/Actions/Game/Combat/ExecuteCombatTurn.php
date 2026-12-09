<?php

namespace App\Actions\Game\Combat;

use App\Catalogs\Game\EnemyPortraitCatalog;
use App\Models\Encounter;
use App\Models\EncounterEnemy;
use App\Models\Hero;
use Illuminate\Database\Eloquent\Collection;
use LogicException;

class ExecuteCombatTurn
{
    public function __construct(
        private readonly CalculateDamage $calculateDamage,
        private readonly DetermineAttackOutcome $determineAttackOutcome,
        private readonly ApplyAttackOutcome $applyAttackOutcome,
        private readonly AttackRoll $attackRoll,
        private readonly CalculateEffectiveStat $calculateEffectiveStat,
        private readonly ProcessActiveEffects $processActiveEffectsAction,
        private readonly ExecuteEnemyPassiveAbilities $executeEnemyPassiveAbilities,
        private readonly SelectEnemyAbility $selectEnemyAbility,
        private readonly ExecuteEnemyAbility $executeEnemyAbility,
        private readonly ManageAbilityCooldowns $manageAbilityCooldowns,
    ) {}

    /**
     * Executes one complete combat turn.
     *
     * @return array{
     *     outcome: string,
     *     rounds: array<int, array<string, mixed>>,
     *     enemies: Collection<int, EncounterEnemy>
     * }
     */
    public function execute(
        Hero $hero,
        Encounter $encounter,
        int $targetEnemyId,
    ): array {
        $enemies = $encounter->enemies()->get();

        $target = $enemies->first(
            fn(EncounterEnemy $enemy): bool =>
            $enemy->id === $targetEnemyId
        );

        if (! $target || $target->status !== 'alive') {
            throw new LogicException(
                'The selected enemy cannot be attacked.'
            );
        }

        $rounds = [];

        // Hero attacks unless stunned.
        $heroIsStunned = collect(
            $hero->ability_state['active_effects'] ?? []
        )->contains(
            fn(array $effect): bool => ($effect['type'] ?? null) === 'control'
                && ($effect['control_type'] ?? null) === 'stun'
        );

        if (! $heroIsStunned) {
            $attack = $this->executeAttack(
                $this->calculateEffectiveStat->execute(
                    $hero,
                    'attack',
                ),
                $this->calculateEffectiveStat->execute(
                    $target,
                    'defense',
                ),
            );

            $attack['damage'] = $this->applyWeaponDamageBonus(
                $hero,
                $attack['damage'],
            );

            $target->current_health = max(
                0,
                $target->current_health - $attack['damage'],
            );

            if ($target->current_health === 0) {
                $target->status = 'defeated';
            }

            $target->save();

            $rounds[] = [
                'type' => 'attack',
                'attacker' => 'hero',
                'enemy_id' => $target->id,
                'name' => $target->name,
                'outcome' => $attack['outcome'],
                'damage' => $attack['damage'],
            ];
        }

        // Process damage over time and reduce timed effects.
        $this->processActiveEffects(
            $hero,
            'hero',
            $rounds,
        );

        // Hero defeated by damage over time.
        if ($hero->current_health === 0) {
            $hero->save();

            return $this->result(
                'defeat',
                $enemies,
                $rounds,
            );
        }

        // Every surviving enemy takes one turn in sort order.
        foreach ($enemies as $enemy) {
            $enemy->refresh();

            if ($enemy->status !== 'alive') {
                continue;
            }

            $passiveEvents = $this->executeEnemyPassiveAbilities->execute(
                $enemy,
                'start_of_turn',
            );

            array_push($rounds, ...$passiveEvents);

            $enemy->refresh();

            // Select an active ability, if one is available.
            $ability = $this->selectEnemyAbility->execute(
                $enemy,
                $enemy->abilities ?? [],
            );

            // Reduce cooldowns that existed before this turn.
            // A newly used ability sets its cooldown afterwards.
            $this->manageAbilityCooldowns->decrement($enemy);

            if ($ability !== null) {
                $damage = $this->executeEnemyAbility->execute(
                    $enemy,
                    $hero,
                    $ability,
                );

                $rounds[] = [
                    'type' => 'ability',
                    'attacker' => 'enemy',
                    'enemy_id' => $enemy->id,
                    'name' => $ability['name'],
                    'portrait' => asset(
                        EnemyPortraitCatalog::get($enemy->enemy_key)
                    ),
                    'outcome' => 'ability',
                    'damage' => $damage,
                ];

                if (in_array($ability['effect'], [
                    'damage_over_time',
                    'debuff',
                    'control',
                    'buff',
                ], true)) {
                    $effectEvent = [
                        'type' => 'effect_applied',
                        'attacker' => 'enemy',
                        'enemy_id' => $enemy->id,
                        'name' => $ability['name'],
                        'outcome' => 'effect_applied',
                        'damage' => 0,
                        'effect' => $ability['effect'],
                        'target' => 'hero',
                    ];

                    if (isset($ability['parameters']['amount'])) {
                        $effectEvent['amount'] = $ability['parameters']['amount'];
                    }

                    if (isset($ability['parameters']['duration'])) {
                        $effectEvent['duration'] = $ability['parameters']['duration'];
                    }

                    if (isset($ability['parameters']['stat'])) {
                        $effectEvent['stat'] = $ability['parameters']['stat'];
                    }

                    if (isset($ability['parameters']['type'])) {
                        $effectEvent['control_type'] = $ability['parameters']['type'];
                    }

                    $rounds[] = $effectEvent;
                }
            } else {
                // Fall back to a normal attack.
                $attack = $this->executeAttack(
                    $this->calculateEffectiveStat->execute(
                        $enemy,
                        'attack',
                    ),
                    $this->calculateEffectiveStat->execute(
                        $hero,
                        'defense',
                    ),
                );

                $hero->current_health = max(
                    0,
                    $hero->current_health - $attack['damage'],
                );

                $rounds[] = [
                    'type' => 'attack',
                    'attacker' => 'enemy',
                    'enemy_id' => $enemy->id,
                    'name' => $enemy->name,
                    'portrait' => asset(
                        EnemyPortraitCatalog::get($enemy->enemy_key)
                    ),
                    'outcome' => $attack['outcome'],
                    'damage' => $attack['damage'],
                ];
            }

            $passiveEvents = $this->executeEnemyPassiveAbilities->execute(
                $enemy,
                'end_of_turn',
            );

            array_push($rounds, ...$passiveEvents);

            // Process damage over time on the enemy.
            $this->processActiveEffects(
                $enemy,
                'enemy',
                $rounds,
            );

            $enemy->refresh();

            if ($enemy->current_health === 0) {
                $enemy->update([
                    'status' => 'defeated',
                ]);
            }

            if ($hero->current_health === 0) {
                break;
            }
        }

        // Persist hero changes from normal enemy attacks as well.
        $hero->save();

        // Hero defeated.
        if ($hero->current_health === 0) {
            return $this->result(
                'defeat',
                $enemies,
                $rounds,
            );
        }

        $enemies = $encounter->enemies()->get();

        // Encounter victory.
        $outcome = $enemies->every(
            fn(EncounterEnemy $enemy): bool =>
            $enemy->status === 'defeated'
        )
            ? 'victory'
            : 'ongoing';

        return $this->result(
            $outcome,
            $enemies,
            $rounds,
        );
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

    private function processActiveEffects(
        Hero|EncounterEnemy $combatant,
        string $target,
        array &$rounds,
    ): void {
        $remainingHealth = $combatant->current_health;

        foreach ($combatant->ability_state['active_effects'] ?? [] as $effect) {
            if ($effect['type'] === 'damage_over_time') {
                $damage = min(
                    $remainingHealth,
                    $effect['amount'],
                );

                if ($damage > 0) {
                    $rounds[] = [
                        'type' => 'effect_tick',
                        'attacker' => 'effect',
                        'enemy_id' => null,
                        'name' => $effect['key'],
                        'outcome' => 'effect_tick',
                        'damage' => $damage,
                        'effect' => 'damage_over_time',
                        'target' => $target,
                        'source' => $effect['source'] ?? null,
                    ];

                    $remainingHealth -= $damage;
                }
            }

            if (
                $effect['duration'] !== null
                && $effect['duration'] <= 1
            ) {
                $rounds[] = [
                    'type' => 'effect_expired',
                    'attacker' => 'effect',
                    'enemy_id' => null,
                    'name' => $effect['key'],
                    'outcome' => 'effect_expired',
                    'damage' => 0,
                    'effect' => $effect['type'],
                    'target' => $target,
                    'source' => $effect['source'] ?? null,
                ];
            }
        }

        $this->processActiveEffectsAction->execute($combatant);
    }

    private function applyWeaponDamageBonus(
        Hero $hero,
        int $damage,
    ): int {
        $multiplier = match ($hero->equipped_weapon) {
            'dreadfang' => 1.2,
            'soulreaper' => 1.5,
            default => 1.0,
        };

        return (int) round($damage * $multiplier);
    }

    /**
     * @param array<int, array<string, mixed>> $rounds
     * @return array{
     *     outcome: string,
     *     rounds: array<int, array<string, mixed>>,
     *     enemies: Collection<int, EncounterEnemy>
     * }
     */
    private function result(
        string $outcome,
        Collection $enemies,
        array $rounds,
    ): array {
        return [
            'outcome' => $outcome,
            'rounds' => $rounds,
            'enemies' => $enemies,
        ];
    }
}
