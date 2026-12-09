<?php

namespace App\Actions\Game\Combat\Simulation;

use App\Catalogs\Game\CombatSimulationProfileCatalog;
use App\Models\Encounter;
use App\Models\Game;
use App\Models\Hero;
use App\Models\Target;
use App\Models\TargetStage;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SimulateEncounterCombatBatch
{
    public function __construct(
        private SimulateEnemyCombat $simulateEnemyCombat,
    ) {}

    public function execute(
        Encounter $encounter,
        string $profile,
        int $iterations = 500,
    ): array {
        $profiles = CombatSimulationProfileCatalog::all();

        if (! isset($profiles[$profile])) {
            throw new InvalidArgumentException(
                "Unknown combat simulation profile: {$profile}",
            );
        }

        if ($iterations < 1) {
            throw new InvalidArgumentException(
                'The number of iterations must be at least 1.',
            );
        }

        $enemies = $encounter->enemies()->get();

        if ($enemies->isEmpty()) {
            throw new InvalidArgumentException(
                'Cannot simulate an encounter without enemies.',
            );
        }

        $heroWins = 0;
        $enemyWins = 0;
        $totalTurns = 0;
        $totalHpLost = 0;
        $totalHpRemaining = 0;
        $minTurns = PHP_INT_MAX;
        $maxTurns = 0;

        $profileData = $profiles[$profile];
        $heroData = $profileData;

        unset($heroData['label']);

        for ($i = 0; $i < $iterations; $i++) {
            DB::beginTransaction();

            try {
                $game = Game::factory()->create();

                $hero = Hero::factory()
                    ->for($game)
                    ->create($heroData);

                $target = $game->targets()->create([
                    'name' => 'Combat Simulation',
                    'slug' => 'combat-simulation',
                    'description' => 'Combat simulation target.',
                    'type' => 'forest',
                    'x' => 50,
                    'y' => 50,
                    'difficulty' => 'normal',
                    'status' => 'available',
                    'sort_order' => 0,
                    'experience_reward' => 0,
                    'gold_reward' => 0,
                ]);

                $stage = TargetStage::factory()
                    ->for($target)
                    ->create();

                $simulationEncounter = $stage->encounters()->create([
                    'name' => 'Combat Simulation',
                    'x' => 50,
                    'y' => 50,
                    'status' => 'available',
                ]);

                foreach ($enemies as $enemy) {
                    $simulationEncounter->enemies()->create(
                        $enemy->only([
                            'enemy_key',
                            'name',
                            'level',
                            'max_health',
                            'current_health',
                            'attack',
                            'defense',
                            'experience_reward',
                            'gold_reward',
                            'status',
                            'sort_order',
                            'edr',
                            'boss_type',
                            'behavior',
                            'abilities',
                            'ability_state',
                        ]),
                    );
                }

                $firstEnemy = $simulationEncounter->enemies()
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->firstOrFail();

                $result = $this->simulateEnemyCombat->execute(
                    $hero,
                    $simulationEncounter,
                    $firstEnemy->id,
                );

                $heroWins += $result['outcome'] === 'victory' ? 1 : 0;
                $enemyWins += $result['outcome'] === 'defeat' ? 1 : 0;

                $totalTurns += $result['turns'];
                $totalHpLost += $profileData['max_health']
                    - $result['hero_health'];
                $totalHpRemaining += $result['hero_health'];

                $minTurns = min($minTurns, $result['turns']);
                $maxTurns = max($maxTurns, $result['turns']);
            } finally {
                DB::rollBack();
            }
        }

        return [
            'iterations' => $iterations,
            'hero_wins' => $heroWins,
            'enemy_wins' => $enemyWins,
            'hero_win_rate' => round($heroWins / $iterations * 100, 2),
            'enemy_win_rate' => round($enemyWins / $iterations * 100, 2),
            'average_turns' => round($totalTurns / $iterations, 2),
            'average_hp_lost' => round($totalHpLost / $iterations, 2),
            'average_hp_remaining' => round($totalHpRemaining / $iterations, 2),
            'min_turns' => $minTurns,
            'max_turns' => $maxTurns,
        ];
    }
}
