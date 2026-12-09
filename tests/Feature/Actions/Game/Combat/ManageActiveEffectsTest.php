<?php

use App\Actions\Game\Combat\ManageActiveEffects;
use App\Models\EncounterEnemy;
use App\Models\Hero;

function activeDebuff(int $amount, int $duration, string $key = 'attack_reduction'): array
{
    return [
        'key' => $key,
        'type' => 'debuff',
        'stat' => 'attack',
        'amount' => $amount,
        'duration' => $duration,
        'source' => 'mire_witch',
    ];
}

it('adds an active effect to a combatant', function () {
    $hero = Hero::factory()->create();

    app(ManageActiveEffects::class)->add(
        $hero,
        activeDebuff(5, 2),
    );

    expect($hero->fresh()->ability_state['active_effects'])
        ->toBe([activeDebuff(5, 2)]);
});

it('replaces a weaker effect with a stronger effect', function () {
    $hero = Hero::factory()->create();

    $action = app(ManageActiveEffects::class);

    $action->add($hero, activeDebuff(3, 2));
    $action->add($hero, activeDebuff(7, 3));

    expect($hero->fresh()->ability_state['active_effects'])
        ->toBe([activeDebuff(7, 3)]);
});

it('does not replace a stronger effect with a weaker effect', function () {
    $hero = Hero::factory()->create();

    $action = app(ManageActiveEffects::class);

    $action->add($hero, activeDebuff(7, 3));
    $action->add($hero, activeDebuff(3, 5));

    expect($hero->fresh()->ability_state['active_effects'])
        ->toBe([activeDebuff(7, 3)]);
});

it('refreshes the duration of an equally strong effect', function () {
    $hero = Hero::factory()->create();

    $action = app(ManageActiveEffects::class);

    $action->add($hero, activeDebuff(5, 2));
    $action->add($hero, activeDebuff(5, 4));

    expect($hero->fresh()->ability_state['active_effects'])
        ->toBe([activeDebuff(5, 4)]);
});

it('keeps effects with different keys independently', function () {
    $hero = Hero::factory()->create();

    $action = app(ManageActiveEffects::class);

    $action->add($hero, activeDebuff(5, 2));
    $action->add($hero, activeDebuff(3, 3, 'defense_reduction'));

    expect($hero->fresh()->ability_state['active_effects'])
        ->toBe([
            activeDebuff(5, 2),
            activeDebuff(3, 3, 'defense_reduction'),
        ]);
});

it('decrements the duration of active effects', function () {
    $hero = Hero::factory()->create();

    $action = app(ManageActiveEffects::class);

    $action->add($hero, activeDebuff(5, 3));
    $action->decrement($hero);

    expect($hero->fresh()->ability_state['active_effects'])
        ->toBe([activeDebuff(5, 2)]);
});

it('removes an active effect when its duration reaches zero', function () {
    $hero = Hero::factory()->create();

    $action = app(ManageActiveEffects::class);

    $action->add($hero, activeDebuff(5, 1));
    $action->decrement($hero);

    expect($hero->fresh()->ability_state['active_effects'])
        ->toBe([]);
});

it('decrements effects independently without removing effects that remain active', function () {
    $hero = Hero::factory()->create();

    $action = app(ManageActiveEffects::class);

    $action->add($hero, activeDebuff(5, 1));
    $action->add($hero, activeDebuff(3, 3, 'defense_reduction'));

    $action->decrement($hero);

    expect($hero->fresh()->ability_state['active_effects'])
        ->toBe([
            activeDebuff(3, 2, 'defense_reduction'),
        ]);
});

it('does not change another combatants active effects', function () {
    $hero = Hero::factory()->create();
    $enemy = EncounterEnemy::factory()->create();

    $action = app(ManageActiveEffects::class);

    $action->add($hero, activeDebuff(5, 2));
    $action->add($enemy, activeDebuff(7, 4));

    $action->decrement($hero);

    expect($hero->fresh()->ability_state['active_effects'])
        ->toBe([activeDebuff(5, 1)])
        ->and($enemy->fresh()->ability_state['active_effects'])
        ->toBe([activeDebuff(7, 4)]);
});

it('preserves permanent effects when decrementing active effects', function () {
    $hero = Hero::factory()->create();

    $permanentBuff = [
        'key' => 'thick_hide',
        'type' => 'stat_modifier',
        'stat' => 'defense',
        'amount' => 5,
        'duration' => null,
        'source' => 'glacier_troll',
        'trigger' => [
            'type' => 'always',
        ],
    ];

    $action = app(ManageActiveEffects::class);

    $action->add($hero, $permanentBuff);
    $action->add($hero, activeDebuff(5, 2));

    $action->decrement($hero);

    expect($hero->fresh()->ability_state['active_effects'])
        ->toBe([
            $permanentBuff,
            activeDebuff(5, 1),
        ]);
});

it('preserves permanent effects while removing expired effects', function () {
    $hero = Hero::factory()->create();

    $permanentBuff = [
        'key' => 'thick_hide',
        'type' => 'stat_modifier',
        'stat' => 'defense',
        'amount' => 5,
        'duration' => null,
        'source' => 'glacier_troll',
        'trigger' => [
            'type' => 'always',
        ],
    ];

    $action = app(ManageActiveEffects::class);

    $action->add($hero, $permanentBuff);
    $action->add($hero, activeDebuff(5, 1));

    $action->decrement($hero);

    expect($hero->fresh()->ability_state['active_effects'])
        ->toBe([$permanentBuff]);
});
