<?php

namespace App\Console\Commands;

use App\Actions\Game\GenerateGameWorld;
use App\Actions\Game\Combat\Simulation\SimulateEncounterCombatBatch;
use App\Models\Encounter;
use App\Models\Game;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SimulateEncounterCombatCommand extends Command
{
    protected $signature = 'game:simulate-encounters
                            {--iterations=500 : Number of simulations per encounter and profile}';

    protected $description = 'Simulate all generated encounters against predefined hero profiles';

    public function handle(
        GenerateGameWorld $generateGameWorld,
        SimulateEncounterCombatBatch $simulator,
    ): int {
        $iterations = (int) $this->option('iterations');

        if ($iterations < 1) {
            $this->error('Iterations must be at least 1.');

            return self::FAILURE;
        }

        DB::beginTransaction();

        try {
            $game = Game::factory()->create([
                'settings' => [
                    'difficulty' => 'normal',
                    'restore_health_after_battle' => true,
                ],
            ]);

            $generateGameWorld->handle($game);

            $encounters = Encounter::query()
                ->with([
                    'targetStage.target.region',
                    'enemies',
                ])
                ->whereHas('targetStage.target', fn($query) => $query->where('game_id', $game->id))
                ->orderBy('target_stage_id')
                ->orderBy('sort_order')
                ->get();

            if ($encounters->isEmpty()) {
                $this->warn('No encounters found in the generated world.');

                return self::SUCCESS;
            }

            $profiles = ['early', 'mid', 'late'];

            $this->info(
                "Running {$iterations} simulations per encounter and profile.",
            );

            $this->newLine();

            $currentRegion = null;
            $currentTarget = null;

            foreach ($encounters as $encounter) {
                $target = $encounter->targetStage->target;
                $regionName = $target->region?->name ?? 'Connections';

                if ($currentRegion !== $regionName) {
                    $currentRegion = $regionName;
                    $currentTarget = null;

                    $this->newLine();
                    $this->components->twoColumnDetail(
                        $regionName,
                        'REGION',
                    );
                }

                if ($currentTarget !== $target->name) {
                    $currentTarget = $target->name;

                    $this->components->twoColumnDetail(
                        $target->name,
                        'TARGET',
                    );
                }

                $enemySummary = $encounter->enemies
                    ->groupBy('name')
                    ->map(fn($enemies) => count($enemies) . 'x ' . $enemies->first()->name)
                    ->implode(', ');

                $this->line("  {$encounter->name} — {$enemySummary}");

                $rows = [];

                foreach ($profiles as $profile) {
                    $result = $simulator->execute(
                        encounter: $encounter,
                        profile: $profile,
                        iterations: $iterations,
                    );

                    $rows[] = [
                        ucfirst($profile),
                        "{$result['hero_win_rate']}%",
                        "{$result['enemy_win_rate']}%",
                        $result['average_turns'],
                        $result['average_hp_lost'],
                        $result['average_hp_remaining'],
                        $result['min_turns'],
                        $result['max_turns'],
                    ];
                }

                $this->table(
                    [
                        'Profile',
                        'Hero Wins',
                        'Enemy Wins',
                        'Avg Turns',
                        'Avg HP Lost',
                        'Avg HP Left',
                        'Min Turns',
                        'Max Turns',
                    ],
                    $rows,
                );
            }

            $this->info('Combat simulations completed.');

            return self::SUCCESS;
        } finally {
            DB::rollBack();
        }
    }
}
