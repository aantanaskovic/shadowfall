<?php

namespace App\Actions\Game\Quests;

use App\Actions\Game\Progression\AwardExperience;
use App\Models\Quest;
use Illuminate\Support\Facades\DB;
use LogicException;

class ClaimQuest
{
    public function __construct(
        private readonly AwardExperience $awardExperience,
    ) {}

    public function execute(Quest $quest): array
    {
        return DB::transaction(function () use ($quest): array {
            $quest = Quest::query()
                ->whereKey($quest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($quest->status !== 'ready' || $quest->claimed_at !== null) {
                throw new LogicException('This quest is not available to claim.');
            }

            $objectives = $quest->objectives()
                ->lockForUpdate()
                ->get();

            if (
                $objectives->isEmpty()
                || $objectives->contains(
                    fn($objective) => $objective->current_quantity < $objective->required_quantity
                )
            ) {
                throw new LogicException('All quest objectives must be completed before claiming.');
            }

            $game = $quest->game()->firstOrFail();

            $hero = $game->hero()
                ->lockForUpdate()
                ->firstOrFail();

            $levelUps = $this->awardExperience->execute(
                $hero,
                (int) $quest->experience_reward,
            );

            $hero->gold += (int) $quest->gold_reward;
            $hero->save();

            $quest->status = 'completed';
            $quest->claimed_at = now();
            $quest->save();

            return $levelUps;
        });
    }
}
