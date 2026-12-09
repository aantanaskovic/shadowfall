<?php

namespace App\Console\Commands;

use App\Actions\Game\Combat\Simulation\SimulateEnemyCombatBatch;
use App\Models\EnemyTemplate;
use Illuminate\Console\Command;

class SimulateEnemyCombatCommand extends Command
{
    protected $signature = 'game:simulate-enemies
                            {--iterations=500 : Number of simulations per enemy and profile}';

    protected $description = 'Simulate enemy combat against all predefined hero profiles';

    public function handle(SimulateEnemyCombatBatch $simulator): int
    {
        $iterations = (int) $this->option('iterations');

        if ($iterations < 1) {
            $this->error('Iterations must be at least 1.');

            return self::FAILURE;
        }

        $templates = EnemyTemplate::query()
            ->where('is_active', true)
            ->orderBy('region_slug')
            ->orderBy('name')
            ->get();

        if ($templates->isEmpty()) {
            $this->warn('No active enemy templates found.');

            return self::SUCCESS;
        }

        $profiles = ['early', 'mid', 'late'];

        $this->info("Running {$iterations} simulations per enemy and profile.");
        $this->newLine();

        foreach ($templates as $template) {
            $this->components->twoColumnDetail(
                $template->name,
                strtoupper($template->region_slug),
            );

            $rows = [];

            foreach ($profiles as $profile) {
                $result = $simulator->execute(
                    template: $template,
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

            $this->newLine();
        }

        $this->info('Combat simulations completed.');

        return self::SUCCESS;
    }
}
