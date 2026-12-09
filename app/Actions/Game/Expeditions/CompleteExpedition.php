<?php

namespace App\Actions\Game\Expeditions;

use App\Actions\Game\Progression\AwardExperience;
use App\Models\Hero;
use Illuminate\Support\Facades\DB;

class CompleteExpedition
{
    public function __construct(
        private readonly AwardExperience $awardExperience,
    ) {}

    public function execute(
        Hero $hero,
        bool $success,
        int $experienceReward,
        int $goldReward,
    ): array {
        return DB::transaction(function () use (
            $hero,
            $success,
            $experienceReward,
            $goldReward,
        ): array {
            if (! $success) {
                $hero->current_health = 1;
                $hero->save();

                return [];
            }

            $levelUps = $this->awardExperience->execute(
                $hero,
                $experienceReward,
            );

            $hero->gold += $goldReward;
            $hero->save();

            return $levelUps;
        });
    }
}
