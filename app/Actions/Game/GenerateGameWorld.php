<?php

namespace App\Actions\Game;

use App\Catalogs\Game\QuestCatalog;
use App\Catalogs\Game\WorldCatalog;
use App\Models\EnemyTemplate;
use App\Models\Game;
use App\Models\Target;
use App\Models\WorldConnection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use LogicException;

class GenerateGameWorld
{
    public function handle(Game $game): void
    {
        DB::transaction(function () use ($game) {
            if ($game->targets()->exists() || $game->quests()->exists()) {
                throw new LogicException('The game world has already been generated.');
            }

            $difficulty = $game->settings['difficulty'] ?? 'normal';

            $regionsBySlug = [];

            foreach (WorldCatalog::regions() as $regionData) {
                $region = $game->regions()->create([
                    'name' => $regionData['name'],
                    'slug' => $regionData['slug'],
                    'description' => $regionData['description'],
                    'sort_order' => $regionData['sort_order'],
                ]);

                $regionsBySlug[$region->slug] = $region;
            }

            $enemyTemplates = EnemyTemplate::query()
                ->where('is_active', true)
                ->get()
                ->keyBy('slug');

            $targetsBySlug = [];

            foreach (WorldCatalog::all() as $targetIndex => $targetData) {
                $target = $game->targets()->create([
                    'name' => $targetData['name'],
                    'slug' => $targetData['slug'],
                    'description' => $targetData['description'],
                    'type' => $targetData['type'],
                    'x' => $targetData['x'],
                    'y' => $targetData['y'],
                    'difficulty' => $targetData['difficulty'],
                    'status' => empty($targetData['requirements'])
                        ? 'available'
                        : 'locked',
                    'sort_order' => $targetData['sort_order'],
                    'experience_reward' => $targetData['experience_reward'],
                    'gold_reward' => $targetData['gold_reward'],
                ]);

                $target->region()->associate($regionsBySlug[$targetData['region_slug']]);
                $target->is_main = $targetData['is_main'];
                $target->save();

                $targetsBySlug[$target->slug] = $target;
            }

            foreach (WorldCatalog::all() as $targetIndex => $targetData) {
                $target = $targetsBySlug[$targetData['slug']];

                foreach ($targetData['requirements'] as $requirementData) {
                    $requirement = $target->requirements()->create([
                        'type' => $requirementData['type'],
                        'required_item_key' => $requirementData['required_item_key'] ?? null,
                        'quantity' => $requirementData['quantity'],
                    ]);

                    if ($requirementData['type'] === 'target_completed') {
                        $requiredTarget = $targetsBySlug[$requirementData['required_target_slug']];

                        $requirement->requiredTarget()->associate($requiredTarget);
                        $requirement->save();
                    }
                }

                $this->generateStages($target, $targetData, $enemyTemplates, $difficulty);
            }

            foreach (WorldCatalog::connections() as $connectionData) {
                $target = $game->targets()->create([
                    'name' => $connectionData['name'],
                    'slug' => $connectionData['slug'],
                    'description' => $connectionData['description'],
                    'type' => $connectionData['type'],
                    'x' => 0,
                    'y' => 0,
                    'difficulty' => $connectionData['difficulty'],
                    'status' => empty($connectionData['requirements'])
                        ? 'available'
                        : 'locked',
                    'sort_order' => $connectionData['sort_order'],
                    'experience_reward' => $connectionData['experience_reward'],
                    'gold_reward' => $connectionData['gold_reward'],
                    'is_main' => false,
                ]);

                $targetsBySlug[$target->slug] = $target;

                foreach ($connectionData['requirements'] as $requirementData) {
                    $requirement = $target->requirements()->create([
                        'type' => $requirementData['type'],
                        'required_item_key' => $requirementData['required_item_key'] ?? null,
                        'quantity' => $requirementData['quantity'],
                    ]);

                    if ($requirementData['type'] === 'target_completed') {
                        $requiredTarget = $targetsBySlug[$requirementData['required_target_slug']];

                        $requirement->requiredTarget()->associate($requiredTarget);
                        $requirement->save();
                    }
                }

                $this->generateStages($target, $connectionData, $enemyTemplates, $difficulty);

                $connection = new WorldConnection();

                $connection->fromRegion()->associate(
                    $regionsBySlug[$connectionData['from_region_slug']]
                );

                $connection->toRegion()->associate(
                    $regionsBySlug[$connectionData['to_region_slug']]
                );

                $connection->target()->associate($target);

                $connection->region_positions = $connectionData['region_positions'];

                $game->connections()->save($connection);
            }

            foreach (QuestCatalog::all() as $questData) {
                $quest = $game->quests()->create([
                    'name' => $questData['name'],
                    'slug' => $questData['slug'],
                    'description' => $questData['description'],
                    'difficulty' => $questData['difficulty'],
                    'status' => $questData['status'],
                    'experience_reward' => $questData['experience_reward'],
                    'gold_reward' => $questData['gold_reward'],
                    'sort_order' => $questData['sort_order'],
                ]);

                foreach ($questData['objectives'] as $objectiveData) {
                    $objective = $quest->objectives()->create([
                        'type' => $objectiveData['type'],
                        'target_type' => $objectiveData['target_type'] ?? null,
                        'target_key' => $objectiveData['target_key'] ?? null,
                        'required_quantity' => $objectiveData['required_quantity'],
                        'current_quantity' => 0,
                        'sort_order' => $objectiveData['sort_order'],
                    ]);

                    if ($objectiveData['type'] === 'complete_target') {
                        $target = $targetsBySlug[$objectiveData['target_slug']];

                        $objective->target()->associate($target);
                        $objective->save();
                    }
                }
            }
        });
    }

    /**
     * @param Collection<string, EnemyTemplate> $enemyTemplates
     */
    private function generateStages(
        Target $target,
        array $targetData,
        Collection $enemyTemplates,
        string $difficulty,
    ): void {
        foreach ($targetData['stages'] as $stageIndex => $stageData) {
            $stageAvailable = $target->status === 'available'
                && $stageIndex === 0;

            $stage = $target->stages()->create([
                'name' => $stageData['name'],
                'description' => $stageData['description'],
                'sort_order' => $stageData['sort_order'],
                'status' => $stageAvailable ? 'available' : 'locked',
            ]);

            foreach ($stageData['encounters'] as $encounterIndex => $encounterData) {
                $encounter = $stage->encounters()->create([
                    'name' => $encounterData['name'],
                    'description' => $encounterData['description'],
                    'x' => $encounterData['x'],
                    'y' => $encounterData['y'],
                    'sort_order' => $encounterData['sort_order'],
                    'status' => $stageAvailable
                        && ($target->region_id !== null || $encounterIndex === 0)
                        ? 'available'
                        : 'locked',
                ]);

                $enemySortOrder = 0;

                foreach ($encounterData['enemies'] as $enemyData) {
                    $enemy = $enemyTemplates->get($enemyData['key']);

                    if ($enemy === null) {
                        throw new LogicException(
                            "Unknown enemy key [{$enemyData['key']}] in the world catalog."
                        );
                    }

                    for ($quantity = 0; $quantity < $enemyData['quantity']; $quantity++) {
                        $encounterEnemy = $encounter->enemies()->make([
                            'enemy_key' => $enemy->slug,
                            'name' => $enemy->name,
                            'level' => 1,
                            'max_health' => $enemy->max_health,
                            'current_health' => $enemy->max_health,
                            'attack' => max(0, $enemy->attack + $this->getEnemyStatModifier(
                                $difficulty,
                                'attack',
                            )),
                            'defense' => max(0, $enemy->defense + $this->getEnemyStatModifier(
                                $difficulty,
                                'defense',
                            )),
                            'experience_reward' => $enemy->experience_reward,
                            'gold_reward' => $enemy->gold_reward,
                            'edr' => $enemy->effective_edr,
                            'boss_type' => $enemy->boss_type,
                            'behavior' => $enemy->behavior,
                            'abilities' => $enemy->abilities,
                            'status' => 'alive',
                            'sort_order' => $enemySortOrder++,
                        ]);

                        $encounterEnemy->enemyTemplate()->associate($enemy);
                        $encounterEnemy->save();
                    }
                }
            }
        }
    }

    private function getEnemyStatModifier(
        string $difficulty,
        string $stat,
    ): int {
        return match ($difficulty) {
            'easy' => match ($stat) {
                'attack' => -2,
                'defense' => -1,
            },
            'hard' => match ($stat) {
                'attack' => 2,
                'defense' => 1,
            },
            default => 0,
        };
    }
}
