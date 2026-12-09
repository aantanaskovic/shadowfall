<?php

use App\Actions\Game\Combat\Simulation\SimulateEnemyCombatBatch;
use App\Models\Encounter;
use App\Models\EncounterEnemy;
use App\Models\EnemyTemplate;
use App\Models\Game;
use App\Models\Hero;
use App\Models\Target;
use App\Models\TargetStage;

it('simulates one enemy against a selected combat profile without persisting temporary game data', function () {
    $template = EnemyTemplate::query()->create([
        'slug' => 'test-enemy',
        'name' => 'Test Enemy',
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

    $result = app(SimulateEnemyCombatBatch::class)->execute(
        template: $template,
        profile: 'early',
        iterations: 1,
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
        ->and($result['hero_win_rate'] + $result['enemy_win_rate'])->toBe(100.0);

    expect(Game::count())->toBe(0)
        ->and(Hero::count())->toBe(0)
        ->and(Target::count())->toBe(0)
        ->and(TargetStage::count())->toBe(0)
        ->and(Encounter::count())->toBe(0)
        ->and(EncounterEnemy::count())->toBe(0);
});

it('aggregates results across multiple simulation iterations', function () {
    $template = EnemyTemplate::query()->create([
        'slug' => 'test-enemy',
        'name' => 'Test Enemy',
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

    $result = app(SimulateEnemyCombatBatch::class)->execute(
        template: $template,
        profile: 'early',
        iterations: 5,
    );

    expect($result['iterations'])->toBe(5)
        ->and($result['hero_wins'] + $result['enemy_wins'])->toBe(5)
        ->and($result['hero_win_rate'] + $result['enemy_win_rate'])->toBe(100.0)
        ->and($result['average_turns'])->toBeGreaterThan(0)
        ->and($result['average_hp_lost'])->toBeGreaterThanOrEqual(0)
        ->and($result['average_hp_remaining'])->toBeGreaterThanOrEqual(0)
        ->and($result['min_turns'])->toBeGreaterThan(0)
        ->and($result['max_turns'])->toBeGreaterThanOrEqual($result['min_turns']);

    expect(Game::count())->toBe(0)
        ->and(Hero::count())->toBe(0)
        ->and(Target::count())->toBe(0)
        ->and(TargetStage::count())->toBe(0)
        ->and(Encounter::count())->toBe(0)
        ->and(EncounterEnemy::count())->toBe(0);
});

it('rejects an unknown combat profile', function () {
    $template = EnemyTemplate::query()->create([
        'slug' => 'test-enemy',
        'name' => 'Test Enemy',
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

    expect(fn() => app(SimulateEnemyCombatBatch::class)->execute(
        template: $template,
        profile: 'invalid',
        iterations: 1,
    ))->toThrow(InvalidArgumentException::class);
});

it('rejects zero simulation iterations', function () {
    $template = EnemyTemplate::query()->create([
        'slug' => 'test-enemy',
        'name' => 'Test Enemy',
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

    expect(fn() => app(SimulateEnemyCombatBatch::class)->execute(
        template: $template,
        profile: 'early',
        iterations: 0,
    ))->toThrow(InvalidArgumentException::class);
});
