<?php

namespace App\Actions\Game\World;

use App\Models\Encounter;
use App\Models\Target;
use App\Models\TargetStage;

class AdvanceWorldProgression
{
    public function execute(Encounter $encounter): ?string
    {
        $stage = TargetStage::query()
            ->whereKey($encounter->target_stage_id)
            ->lockForUpdate()
            ->firstOrFail();

        $target = Target::query()
            ->whereKey($stage->target_id)
            ->lockForUpdate()
            ->firstOrFail();

        // Continue only when the current encounter is completed.
        if ($encounter->status !== 'completed') {
            return null;
        }

        // Do not advance past an unfinished previous encounter.
        $hasPreviousUnfinishedEncounters = $stage->encounters()
            ->where('sort_order', '<', $encounter->sort_order)
            ->where('status', '!=', 'completed')
            ->exists();

        if ($hasPreviousUnfinishedEncounters) {
            return null;
        }

        // Unlock the next encounter in the current stage.
        $nextEncounter = $stage->encounters()
            ->where('sort_order', '>', $encounter->sort_order)
            ->orderBy('sort_order')
            ->lockForUpdate()
            ->first();

        if ($nextEncounter && $nextEncounter->status === 'locked') {
            $nextEncounter->update([
                'status' => 'available',
            ]);
        }

        // Complete the stage when all encounters are completed.
        $hasUnfinishedEncounters = $stage->encounters()
            ->where('status', '!=', 'completed')
            ->exists();

        if ($hasUnfinishedEncounters) {
            return null;
        }

        if ($stage->status !== 'completed') {
            $stage->update([
                'status' => 'completed',
            ]);
        }

        // Unlock the next stage and its first encounter.
        $nextStage = $target->stages()
            ->where('sort_order', '>', $stage->sort_order)
            ->orderBy('sort_order')
            ->lockForUpdate()
            ->first();

        if ($nextStage && $nextStage->status === 'locked') {
            $nextStage->update([
                'status' => 'available',
            ]);

            $firstEncounter = $nextStage->encounters()
                ->orderBy('sort_order')
                ->lockForUpdate()
                ->first();

            if ($firstEncounter) {
                $firstEncounter->update([
                    'status' => 'available',
                ]);
            }
        }

        // Complete the target when all its stages are completed.
        $hasUnfinishedStages = $target->stages()
            ->where('status', '!=', 'completed')
            ->exists();

        if ($hasUnfinishedStages) {
            return null;
        }

        $equipmentReward = null;

        if ($target->status !== 'completed') {
            $target->update([
                'status' => 'completed',
            ]);

            $equipmentReward = app(AwardBossEquipment::class)
                ->execute($target);
        }

        // Evaluate every locked target independently of display order.
        $lockedTargets = Target::query()
            ->where('game_id', $target->game_id)
            ->where('status', 'locked')
            ->with('requirements.requiredTarget')
            ->lockForUpdate()
            ->get();

        foreach ($lockedTargets as $lockedTarget) {
            $requirements = $lockedTarget->requirements;

            $requirementsAreMet = $requirements->isNotEmpty()
                && $requirements->every(
                    fn($requirement): bool =>
                    $requirement->type === 'target_completed'
                        && $requirement->requiredTarget?->status === 'completed'
                );

            if (! $requirementsAreMet) {
                continue;
            }

            $lockedTarget->update([
                'status' => 'available',
            ]);

            // Unlock the first stage and its first encounter.
            $firstStage = $lockedTarget->stages()
                ->orderBy('sort_order')
                ->lockForUpdate()
                ->first();

            if (! $firstStage) {
                continue;
            }

            $firstStage->update([
                'status' => 'available',
            ]);

            $firstStage->encounters()->update([
                'status' => 'available',
            ]);
        }

        return $equipmentReward;
    }
}
