<?php

use App\Actions\Game\Combat\Simulation\SimulateEnemyCombat;

it('returns a victory when the hero defeats the enemy', function () {
    $context = createWorldMapCombatContext(
        heroAttributes: [
            'current_health' => 1000,
            'max_health' => 1000,
            'attack' => 1000,
            'defense' => 100,
        ],
        enemyAttributes: [
            'current_health' => 1,
            'max_health' => 1,
            'attack' => 0,
            'defense' => 0,
        ],
    );

    $result = app(SimulateEnemyCombat::class)->execute(
        $context['hero'],
        $context['encounter'],
        $context['enemy']->id,
    );

    expect($result['outcome'])->toBe('victory');
});

it('returns a defeat when the enemy kills the hero', function () {
    $context = createWorldMapCombatContext(
        heroAttributes: [
            'current_health' => 1,
            'max_health' => 1,
            'attack' => 0,
            'defense' => 0,
        ],
        enemyAttributes: [
            'current_health' => 1000,
            'max_health' => 1000,
            'attack' => 1000,
            'defense' => 100,
        ],
    );

    $result = app(SimulateEnemyCombat::class)->execute(
        $context['hero'],
        $context['encounter'],
        $context['enemy']->id,
    );

    expect($result['outcome'])->toBe('defeat');
});

it('returns the number of turns and remaining health', function () {
    $context = createWorldMapCombatContext(
        heroAttributes: [
            'current_health' => 1000,
            'max_health' => 1000,
            'attack' => 1000,
            'defense' => 100,
        ],
        enemyAttributes: [
            'current_health' => 1,
            'max_health' => 1,
            'attack' => 0,
            'defense' => 0,
        ],
    );

    $result = app(SimulateEnemyCombat::class)->execute(
        $context['hero'],
        $context['encounter'],
        $context['enemy']->id,
    );

    expect($result)
        ->toHaveKeys([
            'outcome',
            'turns',
            'hero_health',
            'enemy_health',
        ])
        ->and($result['turns'])->toBeGreaterThan(0)
        ->and($result['hero_health'])->toBeGreaterThanOrEqual(0)
        ->and($result['enemy_health'])->toBeGreaterThanOrEqual(0);
});

it('does not persist changes to the game after simulation', function () {
    $context = createWorldMapCombatContext(
        heroAttributes: [
            'current_health' => 1000,
            'max_health' => 1000,
            'attack' => 1000,
            'defense' => 100,
        ],
        enemyAttributes: [
            'current_health' => 1,
            'max_health' => 1,
            'attack' => 0,
            'defense' => 0,
        ],
    );

    $heroBefore = $context['hero']->fresh()->only([
        'current_health',
        'experience',
        'gold',
        'level',
    ]);

    $enemyBefore = $context['enemy']->fresh()->only([
        'current_health',
        'status',
        'ability_state',
    ]);

    $encounterStatusBefore = $context['encounter']->fresh()->status;

    app(SimulateEnemyCombat::class)->execute(
        $context['hero'],
        $context['encounter'],
        $context['enemy']->id,
    );

    expect($context['hero']->fresh()->only([
        'current_health',
        'experience',
        'gold',
        'level',
    ]))->toBe($heroBefore);

    expect($context['enemy']->fresh()->only([
        'current_health',
        'status',
        'ability_state',
    ]))->toBe($enemyBefore);

    expect($context['encounter']->fresh()->status)
        ->toBe($encounterStatusBefore);
});
