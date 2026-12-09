<?php

namespace App\Actions\Game\Combat\Simulation;

use App\Actions\Game\Combat\ExecuteCombatTurn;
use App\Models\Encounter;
use App\Models\Hero;
use Illuminate\Support\Facades\DB;
use LogicException;

class SimulateEnemyCombat
{
    public function __construct(
        private ExecuteCombatTurn $executeCombatTurn,
    ) {}

    public function execute(
        Hero $hero,
        Encounter $encounter,
        int $targetEnemyId,
    ): array {
        DB::beginTransaction();

        try {
            $outcome = 'ongoing';
            $turns = 0;

            while ($outcome === 'ongoing') {
                $turn = $this->executeCombatTurn->execute(
                    $hero,
                    $encounter,
                    $targetEnemyId,
                );

                $outcome = $turn['outcome'];
                $turns++;

                $hero->refresh();

                $enemy = $encounter->enemies()
                    ->whereKey($targetEnemyId)
                    ->firstOrFail();

                if ($outcome === 'ongoing' && $enemy->current_health <= 0) {
                    $nextEnemy = $encounter->enemies()
                        ->where('current_health', '>', 0)
                        ->orderBy('id')
                        ->first();

                    if (!$nextEnemy) {
                        $outcome = 'victory';
                    } else {
                        $targetEnemyId = $nextEnemy->id;
                    }
                }

                if ($turns >= 1000 && $outcome === 'ongoing') {
                    throw new LogicException(
                        'Combat simulation exceeded the maximum number of turns.',
                    );
                }
            }

            $heroHealth = $hero->current_health;

            $enemyHealth = $encounter->enemies()
                ->whereKey($targetEnemyId)
                ->value('current_health');

            return [
                'outcome' => $outcome,
                'turns' => $turns,
                'hero_health' => $heroHealth,
                'enemy_health' => max(0, (int) $enemyHealth),
            ];
        } finally {
            DB::rollBack();

            $hero->refresh();
            $encounter->refresh();
        }
    }
}
