<?php

namespace App\Actions\Game\Quests;

use App\Models\EncounterEnemy;
use App\Models\Game;
use App\Models\Quest;
use App\Models\QuestObjective;
use App\Models\Target;

class ProgressQuestObjectives
{
    public function execute(Game $game): void
    {
        $objectives = QuestObjective::query()
            ->whereHas('quest', fn($query) => $query
                ->where('game_id', $game->id)
                ->where('status', 'active'))
            ->whereIn('type', [
                'complete_encounters',
                'defeat_enemies',
                'reach_level',
                'complete_target',
                'discover_region',
                'complete_all_targets',
            ])
            ->get();

        if ($objectives->isEmpty()) {
            return;
        }

        $completedEncounters = $game->targets()
            ->with('stages.encounters')
            ->get()
            ->flatMap(fn($target) => $target->stages)
            ->flatMap(fn($stage) => $stage->encounters)
            ->where('status', 'completed');

        $completedEncounterIds = $completedEncounters->pluck('id');

        $completedEncounterCount = $completedEncounterIds->count();

        $defeatedEnemyCount = $completedEncounterIds->isEmpty()
            ? 0
            : EncounterEnemy::query()
            ->whereIn('encounter_id', $completedEncounterIds)
            ->where('status', 'defeated')
            ->count();

        $heroLevel = (int) ($game->hero?->level ?? 0);

        $completedTargetCount = $game->targets()
            ->where('status', 'completed')
            ->count();

        foreach ($objectives as $objective) {
            $quantity = match ($objective->type) {
                'complete_encounters' => $completedEncounterCount,

                'defeat_enemies' => $defeatedEnemyCount,

                'reach_level' => $heroLevel,

                'complete_target' => $this->completedTargetQuantity(
                    $game,
                    $objective,
                ),

                'discover_region' => $this->completedConnectionQuantity(
                    $game,
                    $objective,
                ),

                'complete_all_targets' => $completedTargetCount,
            };

            $objective->update([
                'current_quantity' => min(
                    $quantity,
                    $objective->required_quantity,
                ),
            ]);
        }

        $objectives->pluck('quest_id')
            ->unique()
            ->each(function ($questId) {
                $quest = Quest::query()
                    ->with('objectives')
                    ->find($questId);

                if (
                    $quest !== null
                    && $quest->status === 'active'
                    && $quest->objectives->isNotEmpty()
                    && $quest->objectives->every(
                        fn($objective) => $objective->current_quantity >= $objective->required_quantity
                    )
                ) {
                    $quest->update([
                        'status' => 'ready',
                    ]);
                }
            });
    }

    private function completedTargetQuantity(
        Game $game,
        QuestObjective $objective,
    ): int {
        $query = Target::query()
            ->where('game_id', $game->id)
            ->where('status', 'completed');

        if ($objective->target_id !== null) {
            $query->whereKey($objective->target_id);
        } elseif ($objective->target_key !== null) {
            $query->where('slug', $objective->target_key);
        } else {
            return 0;
        }

        return (int) $query->exists();
    }

    private function completedConnectionQuantity(
        Game $game,
        QuestObjective $objective,
    ): int {
        if ($objective->target_key === null) {
            return 0;
        }

        return (int) Target::query()
            ->where('game_id', $game->id)
            ->where('slug', $objective->target_key)
            ->where('type', 'connection')
            ->where('status', 'completed')
            ->exists();
    }
}
