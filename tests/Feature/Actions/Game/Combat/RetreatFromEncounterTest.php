<?php

use App\Actions\Game\Combat\RetreatFromEncounter;
use App\Models\Encounter;
use App\Models\EncounterEnemy;
use App\Models\Game;
use App\Models\Hero;
use LogicException;

function createRetreatHero(array $attributes = []): Hero
{
    $game = Game::factory()->create();

    return $game->hero()->create(array_merge([
        'name' => 'Aldric',
        'level' => 1,
        'current_health' => 65,
        'max_health' => 100,
        'attack' => 10,
        'defense' => 5,
        'experience' => 20,
        'gold' => 15,
    ], $attributes));
}

it('returns an unfinished encounter to available status', function () {
    $hero = createRetreatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    app(RetreatFromEncounter::class)->execute($hero, $encounter);

    expect($encounter->fresh()->status)->toBe('available');
});

it('restores all enemies to full health after retreat', function () {
    $hero = createRetreatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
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

    app(RetreatFromEncounter::class)->execute($hero, $encounter);

    foreach ($enemies as $enemy) {
        expect($enemy->fresh()->current_health)
            ->toBe($enemy->max_health)
            ->and($enemy->fresh()->status)->toBe('alive');
    }
});

it('preserves the heroes remaining health after retreat', function () {
    $hero = createRetreatHero([
        'current_health' => 42,
    ]);

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    app(RetreatFromEncounter::class)->execute($hero, $encounter);

    expect($hero->fresh()->current_health)->toBe(42);
});

it('does not award experience or gold after retreat', function () {
    $hero = createRetreatHero([
        'experience' => 20,
        'gold' => 15,
    ]);

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    app(RetreatFromEncounter::class)->execute($hero, $encounter);

    expect($hero->fresh()->experience)->toBe(20)
        ->and($hero->fresh()->gold)->toBe(15);
});

it('does not retreat from a completed encounter', function () {
    $hero = createRetreatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'completed',
    ]);

    expect(fn() => app(RetreatFromEncounter::class)->execute(
        $hero,
        $encounter,
    ))->toThrow(LogicException::class);

    expect($encounter->fresh()->status)->toBe('completed');
});

it('does not retreat from an encounter that has not started', function () {
    $hero = createRetreatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'available',
    ]);

    expect(fn() => app(RetreatFromEncounter::class)->execute(
        $hero,
        $encounter,
    ))->toThrow(LogicException::class);

    expect($encounter->fresh()->status)->toBe('available');
});

it('clears the heroes active effects after retreat', function () {
    $hero = createRetreatHero([
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'piercing_shot',
                    'type' => 'debuff',
                    'stat' => 'defense',
                    'amount' => 3,
                    'duration' => 2,
                    'source' => 'bandit_archer',
                ],
            ],
        ],
    ]);

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    app(RetreatFromEncounter::class)->execute($hero, $encounter);

    expect($hero->fresh()->ability_state['active_effects'])
        ->toBeEmpty();
});

it('clears enemy active effects and cooldowns after retreat', function () {
    $hero = createRetreatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $enemy = EncounterEnemy::factory()->create([
        'encounter_id' => $encounter->id,
        'ability_state' => [
            'cooldowns' => [
                'heavy_strike' => 2,
            ],
            'active_effects' => [
                [
                    'key' => 'battle_fury',
                    'type' => 'stat_modifier',
                    'stat' => 'attack',
                    'amount' => 4,
                    'duration' => null,
                    'source' => 'bandit_raider',
                ],
            ],
        ],
    ]);

    app(RetreatFromEncounter::class)->execute($hero, $encounter);

    expect($enemy->fresh()->ability_state)
        ->toBe([
            'cooldowns' => [],
            'active_effects' => [],
        ]);
});
