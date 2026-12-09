<?php

namespace App\Actions\Game\Combat;

use App\Models\Encounter;
use App\Models\Game;
use Illuminate\Support\Facades\DB;

class AbandonInProgressEncounters
{
    public function execute(Game $game): void
    {
        DB::transaction(function () use ($game): void {
            $hero = $game->hero()
                ->lockForUpdate()
                ->first();

            if ($hero !== null) {
                $abilityState = $hero->ability_state;
                $abilityState['active_effects'] = [];

                $hero->update([
                    'ability_state' => $abilityState,
                ]);
            }

            $encounters = Encounter::query()
                ->whereHas('targetStage.target', function ($query) use ($game) {
                    $query->where('game_id', $game->id);
                })
                ->where('status', 'in_progress')
                ->with('enemies')
                ->lockForUpdate()
                ->get();

            foreach ($encounters as $encounter) {
                $encounter->enemies->each(function ($enemy): void {
                    $enemy->update([
                        'current_health' => $enemy->max_health,
                        'status' => 'alive',
                        'ability_state' => [
                            'cooldowns' => [],
                            'active_effects' => [],
                        ],
                    ]);
                });

                $encounter->update([
                    'status' => 'available',
                ]);
            }
        });
    }
}
