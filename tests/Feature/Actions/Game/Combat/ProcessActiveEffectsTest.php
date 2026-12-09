<?php

use App\Actions\Game\Combat\ProcessActiveEffects;
use App\Models\EncounterEnemy;
use App\Models\Hero;

it('applies damage over time to a hero', function () {
    $hero = Hero::factory()->create([
        'current_health' => 100,
        'max_health' => 100,
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'poison_cloud',
                    'type' => 'damage_over_time',
                    'amount' => 10,
                    'duration' => 3,
                    'source' => 'mire_witch',
                ],
            ],
        ],
    ]);

    app(ProcessActiveEffects::class)->execute($hero);

    expect($hero->fresh()->current_health)->toBe(90);
});

it('applies damage over time to an enemy', function () {
    $enemy = EncounterEnemy::factory()->create([
        'current_health' => 100,
        'max_health' => 100,
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'poison_cloud',
                    'type' => 'damage_over_time',
                    'amount' => 10,
                    'duration' => 3,
                    'source' => 'mire_witch',
                ],
            ],
        ],
    ]);

    app(ProcessActiveEffects::class)->execute($enemy);

    expect($enemy->fresh()->current_health)->toBe(90);
});

it('decrements effect duration after applying damage', function () {
    $hero = Hero::factory()->create([
        'current_health' => 100,
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'poison_cloud',
                    'type' => 'damage_over_time',
                    'amount' => 10,
                    'duration' => 3,
                    'source' => 'mire_witch',
                ],
            ],
        ],
    ]);

    app(ProcessActiveEffects::class)->execute($hero);

    expect($hero->fresh()->ability_state['active_effects'][0]['duration'])
        ->toBe(2);
});

it('removes an effect after its final damage tick', function () {
    $hero = Hero::factory()->create([
        'current_health' => 100,
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'poison_cloud',
                    'type' => 'damage_over_time',
                    'amount' => 10,
                    'duration' => 1,
                    'source' => 'mire_witch',
                ],
            ],
        ],
    ]);

    app(ProcessActiveEffects::class)->execute($hero);

    expect($hero->fresh()->current_health)->toBe(90)
        ->and($hero->fresh()->ability_state['active_effects'])->toBe([]);
});

it('does not allow health to fall below zero', function () {
    $hero = Hero::factory()->create([
        'current_health' => 5,
        'max_health' => 100,
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'poison_cloud',
                    'type' => 'damage_over_time',
                    'amount' => 20,
                    'duration' => 2,
                    'source' => 'mire_witch',
                ],
            ],
        ],
    ]);

    app(ProcessActiveEffects::class)->execute($hero);

    expect($hero->fresh()->current_health)->toBe(0);
});

it('processes multiple damage over time effects independently', function () {
    $hero = Hero::factory()->create([
        'current_health' => 100,
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'poison_cloud',
                    'type' => 'damage_over_time',
                    'amount' => 10,
                    'duration' => 2,
                    'source' => 'mire_witch',
                ],
                [
                    'key' => 'burning',
                    'type' => 'damage_over_time',
                    'amount' => 5,
                    'duration' => 3,
                    'source' => 'ember_hound',
                ],
            ],
        ],
    ]);

    app(ProcessActiveEffects::class)->execute($hero);

    $state = $hero->fresh()->ability_state;

    expect($hero->fresh()->current_health)->toBe(85)
        ->and($state['active_effects'])->toHaveCount(2)
        ->and($state['active_effects'][0]['duration'])->toBe(1)
        ->and($state['active_effects'][1]['duration'])->toBe(2);
});

it('does not modify the ability state of another combatant', function () {
    $hero = Hero::factory()->create([
        'current_health' => 100,
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'poison_cloud',
                    'type' => 'damage_over_time',
                    'amount' => 10,
                    'duration' => 2,
                    'source' => 'mire_witch',
                ],
            ],
        ],
    ]);

    $enemy = EncounterEnemy::factory()->create([
        'current_health' => 100,
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [],
        ],
    ]);

    app(ProcessActiveEffects::class)->execute($hero);

    expect($enemy->fresh()->current_health)->toBe(100)
        ->and($enemy->fresh()->ability_state['active_effects'])->toBe([]);
});

it('preserves cooldowns while processing active effects', function () {
    $hero = Hero::factory()->create([
        'current_health' => 100,
        'ability_state' => [
            'cooldowns' => [
                'heavy_strike' => 2,
            ],
            'active_effects' => [
                [
                    'key' => 'poison_cloud',
                    'type' => 'damage_over_time',
                    'amount' => 10,
                    'duration' => 2,
                    'source' => 'mire_witch',
                ],
            ],
        ],
    ]);

    app(ProcessActiveEffects::class)->execute($hero);

    expect($hero->fresh()->ability_state['cooldowns'])
        ->toBe(['heavy_strike' => 2]);
});

it('preserves permanent effects while processing active effects', function () {
    $hero = Hero::factory()->create([
        'current_health' => 100,
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'thick_hide',
                    'type' => 'stat_modifier',
                    'stat' => 'defense',
                    'amount' => 5,
                    'duration' => null,
                    'source' => 'hero',
                ],
            ],
        ],
    ]);

    app(ProcessActiveEffects::class)->execute($hero);

    expect($hero->fresh()->ability_state['active_effects'])
        ->toHaveCount(1)
        ->and($hero->fresh()->ability_state['active_effects'][0]['duration'])
        ->toBeNull();
});

it('returns the total damage dealt by damage over time effects', function () {
    $hero = Hero::factory()->create([
        'current_health' => 100,
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'poison',
                    'type' => 'damage_over_time',
                    'amount' => 10,
                    'duration' => 2,
                    'source' => 'mire_witch',
                ],
                [
                    'key' => 'burning',
                    'type' => 'damage_over_time',
                    'amount' => 5,
                    'duration' => 2,
                    'source' => 'ember_hound',
                ],
            ],
        ],
    ]);

    $damage = app(ProcessActiveEffects::class)->execute($hero);

    expect($damage)->toBe(15)
        ->and($hero->fresh()->current_health)->toBe(85);
});

it('returns only the actual damage dealt when health reaches zero', function () {
    $hero = Hero::factory()->create([
        'current_health' => 5,
        'max_health' => 100,
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'poison',
                    'type' => 'damage_over_time',
                    'amount' => 20,
                    'duration' => 2,
                    'source' => 'mire_witch',
                ],
            ],
        ],
    ]);

    $damage = app(ProcessActiveEffects::class)->execute($hero);

    expect($damage)->toBe(5)
        ->and($hero->fresh()->current_health)->toBe(0);
});

it('decrements timed non-damage effects without dealing damage', function () {
    $hero = Hero::factory()->create([
        'current_health' => 100,
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'weaken',
                    'type' => 'debuff',
                    'stat' => 'attack',
                    'amount' => 5,
                    'duration' => 2,
                    'source' => 'mire_witch',
                ],
                [
                    'key' => 'stun',
                    'type' => 'control',
                    'control_type' => 'stun',
                    'duration' => 1,
                    'source' => 'mire_witch',
                ],
            ],
        ],
    ]);

    $damage = app(ProcessActiveEffects::class)->execute($hero);

    $effects = $hero->fresh()->ability_state['active_effects'];

    expect($damage)->toBe(0)
        ->and($effects)->toHaveCount(1)
        ->and($effects[0]['key'])->toBe('weaken')
        ->and($effects[0]['duration'])->toBe(1)
        ->and($hero->fresh()->current_health)->toBe(100);
});
