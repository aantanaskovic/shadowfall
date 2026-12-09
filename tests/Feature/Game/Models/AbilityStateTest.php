<?php

use App\Models\EncounterEnemy;
use App\Models\Hero;

it('initializes the hero ability state with default values', function () {
    $hero = Hero::factory()->create();

    expect($hero->ability_state)->toBe([
        'cooldowns' => [],
        'active_effects' => [],
    ]);
});

it('persists the hero ability state', function () {
    $abilityState = [
        'cooldowns' => [
            'heavy_strike' => 2,
        ],
        'active_effects' => [
            [
                'key' => 'stun',
                'type' => 'control',
                'duration' => 1,
                'source' => 'mire_witch',
            ],
        ],
    ];

    $hero = Hero::factory()->create([
        'ability_state' => $abilityState,
    ]);

    expect($hero->fresh()->ability_state)->toBe($abilityState);
});

it('initializes the encounter enemy ability state with default values', function () {
    $enemy = EncounterEnemy::factory()->create();

    expect($enemy->ability_state)->toBe([
        'cooldowns' => [],
        'active_effects' => [],
    ]);
});

it('persists the encounter enemy ability state', function () {
    $abilityState = [
        'cooldowns' => [
            'fire_breath' => 3,
        ],
        'active_effects' => [
            [
                'key' => 'attack_reduction',
                'type' => 'debuff',
                'stat' => 'attack',
                'amount' => 5,
                'duration' => 2,
                'source' => 'mire_witch',
            ],
        ],
    ];

    $enemy = EncounterEnemy::factory()->create([
        'ability_state' => $abilityState,
    ]);

    expect($enemy->fresh()->ability_state)->toBe($abilityState);
});
