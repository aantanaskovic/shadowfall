<?php

namespace App\Actions\Game\Combat;

use App\Models\Encounter;
use App\Models\Hero;
use Illuminate\Support\Facades\DB;
use LogicException;

class RetreatFromEncounter
{

    public function execute(Hero $hero, Encounter $encounter): void
    {
        DB::transaction(function () use ($hero, $encounter): void {
            $encounter = Encounter::query()
                ->whereKey($encounter->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($encounter->status !== 'in_progress') {
                throw new LogicException(
                    'Only encounters in progress can be retreated from.'
                );
            }

            $hero = Hero::query()
                ->whereKey($hero->id)
                ->lockForUpdate()
                ->firstOrFail();

            $abilityState = $hero->ability_state;
            $abilityState['active_effects'] = [];

            $hero->update([
                'ability_state' => $abilityState,
            ]);

            $enemies = $encounter->enemies()
                ->lockForUpdate()
                ->get();

            foreach ($enemies as $enemy) {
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
        });
    }
}
