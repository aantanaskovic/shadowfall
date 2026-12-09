<?php

use App\Actions\Game\Combat\StartEncounter;
use App\Models\Encounter;
use App\Models\EncounterEnemy;
use LogicException;

it('starts an available encounter', function () {
    $encounter = Encounter::factory()->create([
        'status' => 'available',
    ]);

    EncounterEnemy::factory()->count(3)->sequence(
        ['sort_order' => 0],
        ['sort_order' => 1],
        ['sort_order' => 2],
    )->create([
        'encounter_id' => $encounter->id,
        'status' => 'alive',
    ]);

    app(StartEncounter::class)->execute($encounter);

    expect($encounter->fresh()->status)->toBe('in_progress');
});

it('restores every enemy to full health when an encounter starts', function () {
    $encounter = Encounter::factory()->create([
        'status' => 'available',
    ]);

    $enemies = EncounterEnemy::factory()->count(3)->sequence(
        [
            'max_health' => 50,
            'current_health' => 10,
            'sort_order' => 0,
        ],
        [
            'max_health' => 80,
            'current_health' => 25,
            'sort_order' => 1,
        ],
        [
            'max_health' => 100,
            'current_health' => 1,
            'sort_order' => 2,
        ],
    )->create([
        'encounter_id' => $encounter->id,
        'status' => 'defeated',
    ]);

    app(StartEncounter::class)->execute($encounter);

    foreach ($enemies as $enemy) {
        expect($enemy->fresh()->current_health)
            ->toBe($enemy->max_health)
            ->and($enemy->fresh()->status)->toBe('alive');
    }
});

it('does not start a locked encounter', function () {
    $encounter = Encounter::factory()->create([
        'status' => 'locked',
    ]);

    expect(fn() => app(StartEncounter::class)->execute($encounter))
        ->toThrow(LogicException::class);

    expect($encounter->fresh()->status)->toBe('locked');
});

it('does not start an encounter that is already in progress', function () {
    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    expect(fn() => app(StartEncounter::class)->execute($encounter))
        ->toThrow(LogicException::class);
});

it('does not restart a completed encounter', function () {
    $encounter = Encounter::factory()->create([
        'status' => 'completed',
    ]);

    expect(fn() => app(StartEncounter::class)->execute($encounter))
        ->toThrow(LogicException::class);

    expect($encounter->fresh()->status)->toBe('completed');
});

it('does not start an encounter without enemies', function () {
    $encounter = Encounter::factory()->create([
        'status' => 'available',
    ]);

    expect(fn() => app(StartEncounter::class)->execute($encounter))
        ->toThrow(LogicException::class);

    expect($encounter->fresh()->status)->toBe('available');
});

it('executes always passive abilities when an encounter starts', function () {
    $encounter = Encounter::factory()->create([
        'status' => 'available',
    ]);

    $enemy = EncounterEnemy::factory()->create([
        'encounter_id' => $encounter->id,
        'defense' => 10,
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
                'trigger' => [
                    'type' => 'always',
                ],
            ],
        ],
    ]);

    app(StartEncounter::class)->execute($encounter);

    expect($enemy->fresh()->defense)->toBe(10)
        ->and($enemy->fresh()->ability_state['active_effects'])
        ->toContain([
            'key' => 'thick_hide',
            'type' => 'stat_modifier',
            'stat' => 'defense',
            'amount' => 5,
            'duration' => null,
            'source' => $enemy->enemy_key,
            'trigger' => [
                'type' => 'always',
            ],
        ]);
});

it('does not execute passive abilities that are not triggered at encounter start', function () {
    $encounter = Encounter::factory()->create([
        'status' => 'available',
    ]);

    $enemy = EncounterEnemy::factory()->create([
        'encounter_id' => $encounter->id,
        'abilities' => [
            [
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
            ],
        ],
    ]);

    app(StartEncounter::class)->execute($encounter);

    expect($enemy->fresh()->ability_state['active_effects'])
        ->toBeEmpty();
});

it('resets enemy active effects and cooldowns when an encounter starts', function () {
    $encounter = Encounter::factory()->create([
        'status' => 'available',
    ]);

    $enemy = EncounterEnemy::factory()->create([
        'encounter_id' => $encounter->id,
        'ability_state' => [
            'cooldowns' => [
                'piercing_shot' => 2,
            ],
            'active_effects' => [
                [
                    'key' => 'old_effect',
                    'type' => 'debuff',
                    'stat' => 'defense',
                    'amount' => 3,
                    'duration' => 2,
                    'source' => 'bandit_archer',
                ],
            ],
        ],
    ]);

    app(StartEncounter::class)->execute($encounter);

    expect($enemy->fresh()->ability_state)
        ->toBe([
            'cooldowns' => [],
            'active_effects' => [],
        ]);
});
