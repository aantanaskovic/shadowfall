<?php

use App\Actions\Game\Combat\ManageAbilityCooldowns;
use App\Models\EncounterEnemy;
use App\Models\Hero;

it('sets a cooldown for an ability', function () {
    $hero = Hero::factory()->create();

    app(ManageAbilityCooldowns::class)->set($hero, 'heavy_strike', 2);

    expect($hero->fresh()->ability_state['cooldowns'])
        ->toBe(['heavy_strike' => 2]);
});

it('determines whether an ability is on cooldown', function () {
    $hero = Hero::factory()->create();

    $action = app(ManageAbilityCooldowns::class);

    $action->set($hero, 'heavy_strike', 2);

    expect($action->isOnCooldown($hero->fresh(), 'heavy_strike'))
        ->toBeTrue()
        ->and($action->isOnCooldown($hero->fresh(), 'fire_breath'))
        ->toBeFalse();
});

it('decrements cooldowns by one turn', function () {
    $hero = Hero::factory()->create();

    $action = app(ManageAbilityCooldowns::class);

    $action->set($hero, 'heavy_strike', 3);
    $action->decrement($hero);

    expect($hero->fresh()->ability_state['cooldowns'])
        ->toBe(['heavy_strike' => 2]);
});

it('removes a cooldown when it reaches zero', function () {
    $hero = Hero::factory()->create();

    $action = app(ManageAbilityCooldowns::class);

    $action->set($hero, 'heavy_strike', 1);
    $action->decrement($hero);

    expect($hero->fresh()->ability_state['cooldowns'])
        ->toBe([]);
});

it('does not change other ability cooldowns', function () {
    $hero = Hero::factory()->create();

    $action = app(ManageAbilityCooldowns::class);

    $action->set($hero, 'heavy_strike', 2);
    $action->set($hero, 'fire_breath', 4);

    $action->decrement($hero);

    expect($hero->fresh()->ability_state['cooldowns'])
        ->toBe([
            'heavy_strike' => 1,
            'fire_breath' => 3,
        ]);
});

it('does not change another combatants cooldowns', function () {
    $hero = Hero::factory()->create();
    $enemy = EncounterEnemy::factory()->create();

    $action = app(ManageAbilityCooldowns::class);

    $action->set($hero, 'heavy_strike', 2);
    $action->set($enemy, 'heavy_strike', 4);

    $action->decrement($hero);

    expect($hero->fresh()->ability_state['cooldowns'])
        ->toBe(['heavy_strike' => 1])
        ->and($enemy->fresh()->ability_state['cooldowns'])
        ->toBe(['heavy_strike' => 4]);
});
