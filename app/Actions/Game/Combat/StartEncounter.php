<?php

namespace App\Actions\Game\Combat;

use App\Models\Encounter;
use Illuminate\Support\Facades\DB;
use LogicException;

class StartEncounter
{

    public function execute(Encounter $encounter): void
    {
        DB::transaction(function () use ($encounter): void {
            $encounter = Encounter::query()
                ->whereKey($encounter->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($encounter->status !== 'available') {
                throw new LogicException(
                    'Only available encounters can be started.'
                );
            }

            if (! $encounter->enemies()->exists()) {
                throw new LogicException(
                    'An encounter must have at least one enemy.'
                );
            }

            $enemies = $encounter->enemies()
                ->orderBy('sort_order')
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

                app(ExecuteEnemyPassiveAbilities::class)->execute(
                    $enemy,
                    'encounter_start',
                );
            }

            $encounter->update([
                'status' => 'in_progress',
            ]);
        });

        $encounter->refresh();
    }
}
