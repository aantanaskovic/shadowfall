<?php

namespace App\Actions\Game\Combat\Simulation;

use App\Catalogs\Game\CombatSimulationProfileCatalog;
use App\Models\Encounter;
use App\Models\EnemyTemplate;
use App\Models\Game;
use App\Models\Hero;
use App\Models\Target;
use App\Models\TargetStage;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SimulateEnemyCombatBatch
{
    public function __construct(
        private SimulateEnemyCombat $simulateEnemyCombat,
    ) {}

    public function execute(
        EnemyTemplate $template,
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
                    'name' => $template->name,
                    'slug' => $template->slug,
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

                $encounter = Encounter::factory()
                    ->for($stage)
                    ->create();

                $enemy = $encounter->enemies()->create([
                    'enemy_key' => $template->slug,
                    'name' => $template->name,
                    'level' => 1,
                    'max_health' => $template->max_health,
                    'current_health' => $template->max_health,
                    'attack' => $template->attack,
                    'defense' => $template->defense,
                    'experience_reward' => $template->experience_reward,
                    'gold_reward' => $template->gold_reward,
                    'status' => 'alive',
                    'sort_order' => 0,
                    'edr' => $template->effective_edr,
                    'boss_type' => $template->boss_type,
                    'behavior' => $template->behavior,
                    'abilities' => $template->abilities ?? [],
                ]);

                $result = $this->simulateEnemyCombat->execute(
                    $hero,
                    $encounter,
                    $enemy->id,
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
