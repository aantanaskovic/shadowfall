<?php

use App\Models\EnemyTemplate;

it('simulates all active enemy templates against all combat profiles', function () {
    EnemyTemplate::query()->create([
        'slug' => 'active-test-enemy',
        'name' => 'Active Test Enemy',
        'region_slug' => 'forsaken-coast',
        'max_health' => 20,
        'attack' => 1,
        'defense' => 0,
        'experience_reward' => 10,
        'gold_reward' => 5,
        'edr' => 1,
        'boss_type' => 'normal',
        'behavior' => 'aggressive',
        'abilities' => [],
        'is_active' => true,
    ]);

    EnemyTemplate::query()->create([
        'slug' => 'inactive-test-enemy',
        'name' => 'Inactive Test Enemy',
        'region_slug' => 'forsaken-coast',
        'max_health' => 20,
        'attack' => 1,
        'defense' => 0,
        'experience_reward' => 10,
        'gold_reward' => 5,
        'edr' => 1,
        'boss_type' => 'normal',
        'behavior' => 'aggressive',
        'abilities' => [],
        'is_active' => false,
    ]);

    $this->artisan('game:simulate-enemies', [
        '--iterations' => 1,
    ])
        ->expectsOutputToContain('Active Test Enemy')
        ->expectsOutputToContain('Early')
        ->expectsOutputToContain('Mid')
        ->expectsOutputToContain('Late')
        ->doesntExpectOutputToContain('Inactive Test Enemy')
        ->assertExitCode(0);
});
