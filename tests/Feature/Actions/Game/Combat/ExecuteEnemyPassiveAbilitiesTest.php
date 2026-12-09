<?php

use App\Actions\Game\Combat\ExecuteEnemyPassiveAbilities;
use App\Models\EncounterEnemy;

it('executes passive abilities whose triggers match the current phase', function () {
    $enemy = EncounterEnemy::factory()->create([
        'current_health' => 50,
        'max_health' => 100,
        'abilities' => [
            [
                'key' => 'regeneration',
                'name' => 'Regeneration',
                'type' => 'passive',
                'description' => 'Restores health.',
                'effect' => 'heal',
                'parameters' => ['amount' => 5],
                'trigger' => ['type' => 'end_of_turn'],
            ],
            [
                'key' => 'thick_hide',
                'name' => 'Thick Hide',
                'type' => 'passive',
                'description' => 'Increases defense.',
                'effect' => 'buff',
                'parameters' => ['stat' => 'defense', 'amount' => 5],
                'trigger' => ['type' => 'always'],
            ],
        ],
    ]);

    app(ExecuteEnemyPassiveAbilities::class)->execute(
        $enemy,
        'end_of_turn',
    );

    expect($enemy->fresh()->current_health)->toBe(55)
        ->and($enemy->fresh()->ability_state['active_effects'])->toBeEmpty();
});

it('skips passive abilities whose triggers do not match the current phase', function () {
    $enemy = EncounterEnemy::factory()->create([
        'current_health' => 50,
        'max_health' => 100,
        'abilities' => [
            [
                'key' => 'regeneration',
                'name' => 'Regeneration',
                'type' => 'passive',
                'description' => 'Restores health.',
                'effect' => 'heal',
                'parameters' => ['amount' => 5],
                'trigger' => ['type' => 'end_of_turn'],
            ],
        ],
    ]);

    app(ExecuteEnemyPassiveAbilities::class)->execute(
        $enemy,
        'start_of_turn',
    );

    expect($enemy->fresh()->current_health)->toBe(50);
});

it('executes multiple passive abilities with matching triggers', function () {
    $enemy = EncounterEnemy::factory()->create([
        'current_health' => 50,
        'max_health' => 100,
        'defense' => 10,
        'abilities' => [
            [
                'key' => 'regeneration',
                'name' => 'Regeneration',
                'type' => 'passive',
                'description' => 'Restores health.',
                'effect' => 'heal',
                'parameters' => ['amount' => 5],
                'trigger' => ['type' => 'end_of_turn'],
            ],
            [
                'key' => 'battle_fury',
                'name' => 'Battle Fury',
                'type' => 'passive',
                'description' => 'Increases defense.',
                'effect' => 'buff',
                'parameters' => ['stat' => 'defense', 'amount' => 5],
                'trigger' => ['type' => 'end_of_turn'],
            ],
        ],
    ]);

    app(ExecuteEnemyPassiveAbilities::class)->execute(
        $enemy,
        'end_of_turn',
    );

    expect($enemy->fresh()->current_health)->toBe(55)
        ->and($enemy->fresh()->ability_state['active_effects'])->toHaveCount(1)
        ->and($enemy->fresh()->ability_state['active_effects'][0])
        ->toMatchArray([
            'key' => 'battle_fury',
            'type' => 'stat_modifier',
            'stat' => 'defense',
            'amount' => 5,
            'duration' => null,
        ]);
});

it('preserves existing ability state when executing passive abilities', function () {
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
        'abilities' => [
            [
                'key' => 'thick_hide',
                'name' => 'Thick Hide',
                'type' => 'passive',
                'description' => 'Increases defense.',
                'effect' => 'buff',
                'parameters' => ['stat' => 'defense', 'amount' => 5],
                'trigger' => ['type' => 'always'],
            ],
        ],
    ]);

    app(ExecuteEnemyPassiveAbilities::class)->execute(
        $enemy,
        'encounter_start',
    );

    expect($enemy->fresh()->ability_state['cooldowns'])
        ->toBe(['heavy_strike' => 2])
        ->and($enemy->fresh()->ability_state['active_effects'])->toHaveCount(2)
        ->and($enemy->fresh()->ability_state['active_effects'][0]['key'])
        ->toBe('attack_reduction')
        ->and($enemy->fresh()->ability_state['active_effects'][1]['key'])
        ->toBe('thick_hide');
});

it('does not execute active abilities', function () {
    $enemy = EncounterEnemy::factory()->create([
        'current_health' => 50,
        'max_health' => 100,
        'abilities' => [
            [
                'key' => 'heavy_strike',
                'name' => 'Heavy Strike',
                'type' => 'active',
                'description' => 'Deals heavy damage.',
                'effect' => 'damage',
                'parameters' => ['multiplier' => 2],
                'trigger' => ['type' => 'always'],
                'priority' => 10,
                'chance' => 100,
                'cooldown' => 2,
            ],
        ],
    ]);

    app(ExecuteEnemyPassiveAbilities::class)->execute(
        $enemy,
        'encounter_start',
    );

    expect($enemy->fresh()->current_health)->toBe(50)
        ->and($enemy->fresh()->ability_state['active_effects'])->toBeEmpty();
});

it('does nothing when the enemy has no abilities', function () {
    $enemy = EncounterEnemy::factory()->create([
        'abilities' => [],
    ]);

    app(ExecuteEnemyPassiveAbilities::class)->execute(
        $enemy,
        'encounter_start',
    );

    expect($enemy->fresh()->ability_state['active_effects'])->toBeEmpty();
});

it('executes health below passive abilities when health is below the threshold', function () {
    $enemy = EncounterEnemy::factory()->create([
        'current_health' => 40,
        'max_health' => 100,
        'abilities' => [
            [
                'key' => 'desperate_regeneration',
                'name' => 'Desperate Regeneration',
                'type' => 'passive',
                'description' => 'Restores health when badly wounded.',
                'effect' => 'heal',
                'parameters' => ['amount' => 10],
                'trigger' => [
                    'type' => 'health_below',
                    'percentage' => 50,
                ],
            ],
        ],
    ]);

    app(ExecuteEnemyPassiveAbilities::class)->execute(
        $enemy,
        'start_of_turn',
    );

    expect($enemy->fresh()->current_health)->toBe(50);
});

it('includes enemy portrait and passive ability details in the combat log event', function () {
    $enemy = EncounterEnemy::factory()->create([
        'enemy_key' => 'coastal-bandit',
        'name' => 'Coastal Bandit',
        'abilities' => [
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
                'trigger' => ['type' => 'always'],
            ],
        ],
    ]);

    $events = app(ExecuteEnemyPassiveAbilities::class)->execute(
        $enemy,
        'encounter_start',
    );

    expect($events)->toHaveCount(1)
        ->and($events[0])->toMatchArray([
            'type' => 'passive',
            'attacker' => 'enemy',
            'enemy_id' => $enemy->id,
            'enemy_name' => 'Coastal Bandit',
            'portrait' => asset('images/enemies/forsaken-coast/coastal-bandit.png'),
            'ability_name' => 'Thick Hide',
            'ability_description' => 'Increases defense.',
            'outcome' => 'passive',
            'damage' => 0,
            'heal' => 0,
        ]);
});

it('sets a cooldown after successfully executing a passive healing ability', function () {
    $enemy = EncounterEnemy::factory()->create([
        'current_health' => 50,
        'max_health' => 100,
        'abilities' => [
            [
                'key' => 'regeneration',
                'name' => 'Regeneration',
                'type' => 'passive',
                'description' => 'Restores health.',
                'effect' => 'heal',
                'parameters' => ['amount' => 5],
                'trigger' => ['type' => 'end_of_turn'],
                'cooldown' => 3,
            ],
        ],
    ]);

    app(ExecuteEnemyPassiveAbilities::class)->execute(
        $enemy,
        'end_of_turn',
    );

    expect($enemy->fresh()->current_health)->toBe(55)
        ->and($enemy->fresh()->ability_state['cooldowns'])
        ->toBe(['regeneration' => 3]);
});

it('does not set a cooldown when a passive healing ability restores no health', function () {
    $enemy = EncounterEnemy::factory()->create([
        'current_health' => 100,
        'max_health' => 100,
        'abilities' => [
            [
                'key' => 'regeneration',
                'name' => 'Regeneration',
                'type' => 'passive',
                'description' => 'Restores health.',
                'effect' => 'heal',
                'parameters' => ['amount' => 5],
                'trigger' => ['type' => 'end_of_turn'],
                'cooldown' => 3,
            ],
        ],
    ]);

    app(ExecuteEnemyPassiveAbilities::class)->execute(
        $enemy,
        'end_of_turn',
    );

    expect($enemy->fresh()->current_health)->toBe(100)
        ->and($enemy->fresh()->ability_state['cooldowns'])
        ->toBeEmpty();
});
