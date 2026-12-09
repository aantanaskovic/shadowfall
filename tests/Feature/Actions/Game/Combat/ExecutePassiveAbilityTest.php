<?php

use App\Actions\Game\Combat\CalculateEffectiveStat;
use App\Actions\Game\Combat\ExecutePassiveAbility;
use App\Models\EncounterEnemy;

function regenerationAbility(array $overrides = []): array
{
    return array_replace([
        'key' => 'regeneration',
        'name' => 'Regeneration',
        'type' => 'passive',
        'description' => 'Restores health at the end of each turn.',
        'effect' => 'heal',
        'parameters' => [
            'amount' => 5,
        ],
        'trigger' => [
            'type' => 'end_of_turn',
        ],
    ], $overrides);
}

it('heals the enemy that owns the regeneration ability', function () {
    $enemy = EncounterEnemy::factory()->create([
        'current_health' => 50,
        'max_health' => 100,
    ]);

    $healing = app(ExecutePassiveAbility::class)->execute(
        $enemy,
        regenerationAbility(),
    );

    expect($healing)->toBe(5)
        ->and($enemy->fresh()->current_health)->toBe(55);
});

it('does not heal the enemy above maximum health', function () {
    $enemy = EncounterEnemy::factory()->create([
        'current_health' => 98,
        'max_health' => 100,
    ]);

    $healing = app(ExecutePassiveAbility::class)->execute(
        $enemy,
        regenerationAbility(),
    );

    expect($healing)->toBe(2)
        ->and($enemy->fresh()->current_health)->toBe(100);
});

it('does not heal an enemy that is already at maximum health', function () {
    $enemy = EncounterEnemy::factory()->create([
        'current_health' => 100,
        'max_health' => 100,
    ]);

    $healing = app(ExecutePassiveAbility::class)->execute(
        $enemy,
        regenerationAbility(),
    );

    expect($healing)->toBe(0)
        ->and($enemy->fresh()->current_health)->toBe(100);
});

it('does not modify the enemy maximum health when regenerating', function () {
    $enemy = EncounterEnemy::factory()->create([
        'current_health' => 50,
        'max_health' => 100,
    ]);

    app(ExecutePassiveAbility::class)->execute(
        $enemy,
        regenerationAbility(),
    );

    expect($enemy->fresh()->max_health)->toBe(100);
});

it('preserves existing ability state when regenerating', function () {
    $enemy = EncounterEnemy::factory()->create([
        'current_health' => 50,
        'max_health' => 100,
        'ability_state' => [
            'cooldowns' => [
                'heavy_strike' => 2,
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
        ],
    ]);

    app(ExecutePassiveAbility::class)->execute(
        $enemy,
        regenerationAbility(),
    );

    expect($enemy->fresh()->ability_state)->toBe([
        'cooldowns' => [
            'heavy_strike' => 2,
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
    ]);
});

it('applies a passive defense buff to its owner', function () {
    $enemy = EncounterEnemy::factory()->create([
        'defense' => 10,
    ]);

    $result = app(ExecutePassiveAbility::class)->execute(
        $enemy,
        [
            'key' => 'thick_hide',
            'name' => 'Thick Hide',
            'type' => 'passive',
            'description' => 'Increases defense.',
            'effect' => 'buff',
            'parameters' => [
                'stat' => 'defense',
                'amount' => 5,
            ],
            'trigger' => [
                'type' => 'always',
            ],
        ],
    );

    expect($result)->toBe(0)
        ->and($enemy->fresh()->defense)->toBe(10)
        ->and($enemy->fresh()->ability_state['active_effects'])->toBe([
            [
                'key' => 'thick_hide',
                'type' => 'stat_modifier',
                'stat' => 'defense',
                'amount' => 5,
                'duration' => null,
                'source' => $enemy->enemy_key,
                'trigger' => [
                    'type' => 'always',
                ],
            ],
        ]);
});

it('applies a passive attack buff to its owner', function () {
    $enemy = EncounterEnemy::factory()->create([
        'attack' => 20,
    ]);

    app(ExecutePassiveAbility::class)->execute(
        $enemy,
        [
            'key' => 'battle_fury',
            'name' => 'Battle Fury',
            'type' => 'passive',
            'description' => 'Increases attack.',
            'effect' => 'buff',
            'parameters' => [
                'stat' => 'attack',
                'amount' => 5,
            ],
            'trigger' => [
                'type' => 'always',
            ],
        ],
    );

    expect($enemy->fresh()->attack)->toBe(20)
        ->and($enemy->fresh()->ability_state['active_effects'][0]['amount'])
        ->toBe(5);
});

it('preserves existing active effects when applying a passive buff', function () {
    $enemy = EncounterEnemy::factory()->create([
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
            ],
        ],
    ]);

    app(ExecutePassiveAbility::class)->execute(
        $enemy,
        [
            'key' => 'thick_hide',
            'name' => 'Thick Hide',
            'type' => 'passive',
            'description' => 'Increases defense.',
            'effect' => 'buff',
            'parameters' => [
                'stat' => 'defense',
                'amount' => 5,
            ],
            'trigger' => [
                'type' => 'always',
            ],
        ],
    );

    expect($enemy->fresh()->ability_state['active_effects'])->toHaveCount(2)
        ->and($enemy->fresh()->ability_state['active_effects'][0]['key'])
        ->toBe('weaken')
        ->and($enemy->fresh()->ability_state['active_effects'][1]['key'])
        ->toBe('thick_hide');
});

it('does not duplicate a passive buff when applied repeatedly', function () {
    $enemy = EncounterEnemy::factory()->create();

    $ability = [
        'key' => 'thick_hide',
        'name' => 'Thick Hide',
        'type' => 'passive',
        'description' => 'Increases defense.',
        'effect' => 'buff',
        'parameters' => [
            'stat' => 'defense',
            'amount' => 5,
        ],
        'trigger' => [
            'type' => 'always',
        ],
    ];

    app(ExecutePassiveAbility::class)->execute($enemy, $ability);
    app(ExecutePassiveAbility::class)->execute($enemy, $ability);

    expect($enemy->fresh()->ability_state['active_effects'])->toHaveCount(1);
});

it('increases the effective stat without modifying the base stat', function () {
    $enemy = EncounterEnemy::factory()->create([
        'defense' => 10,
    ]);

    app(ExecutePassiveAbility::class)->execute(
        $enemy,
        [
            'key' => 'thick_hide',
            'name' => 'Thick Hide',
            'type' => 'passive',
            'description' => 'Increases defense.',
            'effect' => 'buff',
            'parameters' => [
                'stat' => 'defense',
                'amount' => 5,
            ],
            'trigger' => [
                'type' => 'always',
            ],
        ],
    );

    expect($enemy->fresh()->defense)->toBe(10)
        ->and(app(CalculateEffectiveStat::class)->execute(
            $enemy->fresh(),
            'defense',
        ))->toBe(15);
});
