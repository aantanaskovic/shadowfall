<?php

use App\Actions\Game\Combat\Simulation\SimulateEncounterCombatBatch;
use App\Models\Encounter;
use App\Models\EncounterEnemy;
use App\Models\Game;
use App\Models\Hero;
use App\Models\Target;
use App\Models\TargetStage;

it('simulates all enemies in an encounter', function () {
    $context = createWorldMapCombatContext(
        enemyAttributes: [
            'current_health' => 1,
            'max_health' => 1,
            'attack' => 0,
            'defense' => 0,
        ],
    );

    $secondEnemy = $context['enemy']->replicate();
    $secondEnemy->sort_order = 1;
    $context['encounter']->enemies()->save($secondEnemy);

    $result = app(SimulateEncounterCombatBatch::class)->execute(
        $context['encounter'],
        'early',
        1,
    );

    expect($result)
        ->toHaveKeys([
            'iterations',
            'hero_wins',
            'enemy_wins',
            'hero_win_rate',
            'enemy_win_rate',
            'average_turns',
            'average_hp_lost',
            'average_hp_remaining',
            'min_turns',
            'max_turns',
        ])
        ->and($result['iterations'])->toBe(1)
        ->and($result['hero_wins'] + $result['enemy_wins'])->toBe(1)
        ->and($result['hero_wins'])->toBe(1);
});

it('aggregates results across multiple encounter simulations', function () {
    $context = createWorldMapCombatContext(
        enemyAttributes: [
            'current_health' => 1,
            'max_health' => 1,
            'attack' => 0,
            'defense' => 0,
        ],
    );

    $secondEnemy = $context['enemy']->replicate();
    $secondEnemy->sort_order = 1;
    $context['encounter']->enemies()->save($secondEnemy);

    $result = app(SimulateEncounterCombatBatch::class)->execute(
        $context['encounter'],
        'early',
        5,
    );

    expect($result['iterations'])->toBe(5)
        ->and($result['hero_wins'])->toBe(5)
        ->and($result['enemy_wins'])->toBe(0)
        ->and($result['hero_win_rate'])->toBe(100.0)
        ->and($result['enemy_win_rate'])->toBe(0.0);
});

it('does not persist temporary records after simulation', function () {
    $context = createWorldMapCombatContext(
        enemyAttributes: [
            'current_health' => 1,
            'max_health' => 1,
            'attack' => 0,
            'defense' => 0,
        ],
    );

    $countsBefore = [
        Game::count(),
        Hero::count(),
        Target::count(),
        TargetStage::count(),
        Encounter::count(),
        EncounterEnemy::count(),
    ];

    app(SimulateEncounterCombatBatch::class)->execute(
        $context['encounter'],
        'early',
        2,
    );

    expect([
        Game::count(),
        Hero::count(),
        Target::count(),
        TargetStage::count(),
        Encounter::count(),
        EncounterEnemy::count(),
    ])->toBe($countsBefore);
});
