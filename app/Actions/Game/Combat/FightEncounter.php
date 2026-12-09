<?php

namespace App\Actions\Game\Combat;

use App\Actions\Game\Expeditions\CompleteExpedition;
use App\Actions\Game\Quests\ProgressQuestObjectives;
use App\Actions\Game\World\AdvanceWorldProgression;
use App\Models\Encounter;
use App\Models\EncounterEnemy;
use App\Models\Hero;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use LogicException;

class FightEncounter
{
    public function __construct(
        private readonly ExecuteCombatTurn $executeCombatTurn,
        private readonly CompleteExpedition $completeExpedition,
        private readonly AdvanceWorldProgression $advanceWorldProgression,
        private readonly ProgressQuestObjectives $progressQuestObjectives,
    ) {}

    /**
     * @return array{
     *     outcome: string,
     *     hero: array<string, int|string>,
     *     enemies: array<int, array<string, int|string>>,
     *     rounds: array<int, array<string, mixed>>,
     *     level_ups: array,
     *     rewards: array
     * }
     */
    public function execute(
        Hero $hero,
        Encounter $encounter,
        int $targetEnemyId,
    ): array {
        return DB::transaction(function () use (
            $hero,
            $encounter,
            $targetEnemyId,
        ): array {
            $encounter = Encounter::query()
                ->whereKey($encounter->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($encounter->status !== 'in_progress') {
                throw new LogicException(
                    'Only encounters in progress can be fought.'
                );
            }

            $hero = Hero::query()
                ->whereKey($hero->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Lock all enemies before executing the combat turn.
            $enemies = $encounter->enemies()
                ->lockForUpdate()
                ->get();

            $target = $enemies->first(
                fn(EncounterEnemy $enemy): bool =>
                $enemy->id === $targetEnemyId
            );

            if (! $target || $target->status !== 'alive') {
                throw new LogicException(
                    'The selected enemy cannot be attacked.'
                );
            }

            $combatResult = $this->executeCombatTurn->execute(
                $hero,
                $encounter,
                $targetEnemyId,
            );

            $rounds = $combatResult['rounds'];
            $enemies = $combatResult['enemies'];
            $levelUps = [];

            // Hero defeated.
            if ($combatResult['outcome'] === 'defeat') {
                $this->clearHeroActiveEffects($hero);

                $this->completeExpedition->execute(
                    $hero,
                    false,
                    0,
                    0,
                );

                $this->resetEncounter($encounter);
                $enemies = $encounter->enemies;

                return $this->result(
                    'defeat',
                    $hero,
                    $enemies,
                    $rounds,
                    $levelUps,
                );
            }

            // Encounter victory.
            if ($combatResult['outcome'] === 'victory') {
                $experienceReward = (int) $enemies->sum(
                    'experience_reward'
                );

                $goldReward = (int) $enemies->sum(
                    'gold_reward'
                );

                $encounter->update([
                    'status' => 'completed',
                ]);

                $equipmentReward = $this->advanceWorldProgression->execute(
                    $encounter
                );

                $levelUps = $this->completeExpedition->execute(
                    $hero,
                    true,
                    $experienceReward,
                    $goldReward,
                );

                $this->progressQuestObjectives->execute($hero->game);

                return $this->result(
                    'victory',
                    $hero,
                    $enemies,
                    $rounds,
                    $levelUps,
                    [
                        'experience' => $experienceReward,
                        'gold' => $goldReward,
                        ...($equipmentReward !== null
                            ? ['equipment' => $equipmentReward]
                            : []),
                    ],
                );
            }

            return $this->result(
                'ongoing',
                $hero,
                $enemies,
                $rounds,
                $levelUps,
            );
        });
    }

    private function clearHeroActiveEffects(Hero $hero): void
    {
        $abilityState = $hero->ability_state;
        $abilityState['active_effects'] = [];

        $hero->update([
            'ability_state' => $abilityState,
        ]);
    }

    private function resetEncounter(Encounter $encounter): void
    {
        foreach ($encounter->enemies()->get() as $enemy) {
            $enemy->update([
                'current_health' => $enemy->max_health,
                'status' => 'alive',
                'ability_state' => [
                    'cooldowns' => [],
                    'active_effects' => [],
                ],
            ]);
        }

        $encounter->update([
            'status' => 'available',
        ]);

        $encounter->load('enemies');
    }

    /**
     * @param array<int, array<string, mixed>> $rounds
     * @param array<int, array<string, int>> $levelUps
     */
    private function result(
        string $outcome,
        Hero $hero,
        Collection $enemies,
        array $rounds,
        array $levelUps,
        array $rewards = [],
    ): array {
        return [
            'outcome' => $outcome,
            'hero' => [
                'current_health' => $hero->fresh()->current_health,
                'max_health' => $hero->max_health,
                'attack' => $hero->attack,
                'defense' => $hero->defense,
            ],
            'enemies' => $enemies->map(
                fn(EncounterEnemy $enemy): array => [
                    'id' => $enemy->id,
                    'name' => $enemy->name,
                    'current_health' => $enemy->current_health,
                    'max_health' => $enemy->max_health,
                    'status' => $enemy->status,
                ]
            )->all(),
            'rounds' => $rounds,
            'level_ups' => $levelUps,
            'rewards' => $rewards,
        ];
    }
}
