<?php

use App\Actions\Game\Combat\ManageAbilityCooldowns;
use App\Actions\Game\Combat\SelectEnemyAbility;
use App\Models\EncounterEnemy;

function selectableAbility(array $overrides = []): array
{
    return array_replace([
        'key' => 'heavy_strike',
        'name' => 'Heavy Strike',
        'type' => 'active',
        'description' => 'A powerful attack.',
        'effect' => 'damage',
        'parameters' => ['multiplier' => 2],
        'trigger' => ['type' => 'always'],
        'priority' => 10,
        'chance' => 100,
        'cooldown' => 2,
    ], $overrides);
}

it('selects the available ability with the highest priority', function () {
    $enemy = EncounterEnemy::factory()->create();

    $abilities = [
        selectableAbility([
            'key' => 'quick_strike',
            'priority' => 5,
        ]),
        selectableAbility([
            'key' => 'heavy_strike',
            'priority' => 10,
        ]),
    ];

    $selected = app(SelectEnemyAbility::class)->execute($enemy, $abilities);

    expect($selected['key'])->toBe('heavy_strike');
});

it('tries the next ability when the highest priority ability fails its chance', function () {
    $enemy = EncounterEnemy::factory()->create();

    $abilities = [
        selectableAbility([
            'key' => 'heavy_strike',
            'priority' => 10,
            'chance' => 0,
        ]),
        selectableAbility([
            'key' => 'quick_strike',
            'priority' => 5,
            'chance' => 100,
        ]),
    ];

    $selected = app(SelectEnemyAbility::class)->execute($enemy, $abilities);

    expect($selected['key'])->toBe('quick_strike');
});

it('returns null when no ability passes its chance', function () {
    $enemy = EncounterEnemy::factory()->create();

    $abilities = [
        selectableAbility([
            'key' => 'heavy_strike',
            'chance' => 0,
        ]),
        selectableAbility([
            'key' => 'quick_strike',
            'priority' => 5,
            'chance' => 0,
        ]),
    ];

    $selected = app(SelectEnemyAbility::class)->execute($enemy, $abilities);

    expect($selected)->toBeNull();
});

it('ignores passive abilities without priority', function () {
    $enemy = EncounterEnemy::factory()->create();

    $passiveAbility = [
        'key' => 'passive_regeneration',
        'name' => 'Regeneration',
        'type' => 'passive',
        'description' => 'Restores health at the end of each turn.',
        'effect' => 'heal',
        'parameters' => ['amount' => 5],
        'trigger' => ['type' => 'end_of_turn'],
    ];

    $abilities = [
        $passiveAbility,
        selectableAbility([
            'key' => 'heavy_strike',
            'priority' => 10,
        ]),
    ];

    $selected = app(SelectEnemyAbility::class)->execute($enemy, $abilities);

    expect($selected['key'])->toBe('heavy_strike');
});

it('ignores abilities that are on cooldown', function () {
    $enemy = EncounterEnemy::factory()->create([
        'ability_state' => [
            'cooldowns' => ['heavy_strike' => 2],
            'active_effects' => [],
        ],
    ]);

    $abilities = [
        selectableAbility([
            'key' => 'heavy_strike',
            'priority' => 10,
        ]),
        selectableAbility([
            'key' => 'quick_strike',
            'priority' => 5,
        ]),
    ];

    $selected = app(SelectEnemyAbility::class)->execute($enemy, $abilities);

    expect($selected['key'])->toBe('quick_strike');
});

it('returns null when the ability list is empty', function () {
    $enemy = EncounterEnemy::factory()->create();

    $selected = app(SelectEnemyAbility::class)->execute($enemy, []);

    expect($selected)->toBeNull();
});

it('does not modify the enemy ability state when selecting an ability', function () {
    $enemy = EncounterEnemy::factory()->create();

    $originalState = $enemy->ability_state;

    app(SelectEnemyAbility::class)->execute(
        $enemy,
        [selectableAbility()],
    );

    expect($enemy->fresh()->ability_state)->toBe($originalState);
});

it('makes an ability available again after its cooldown expires', function () {
    $enemy = EncounterEnemy::factory()->create();

    $selection = new SelectEnemyAbility;
    $cooldowns = new ManageAbilityCooldowns;

    $ability = selectableAbility([
        'key' => 'heavy_strike',
        'cooldown' => 2,
    ]);

    $cooldowns->set($enemy, 'heavy_strike', 2);

    // First turn: cooldown is 2.
    expect($selection->execute($enemy->fresh(), [$ability]))
        ->toBeNull();

    $cooldowns->decrement($enemy->fresh());

    // Second turn: cooldown is 1.
    expect($selection->execute($enemy->fresh(), [$ability]))
        ->toBeNull();

    $cooldowns->decrement($enemy->fresh());

    // Third turn: cooldown has expired.
    expect($selection->execute($enemy->fresh(), [$ability])['key'])
        ->toBe('heavy_strike');
});

it('selects the next available ability when the higher priority trigger does not match the phase', function () {
    $enemy = EncounterEnemy::factory()->create();

    $abilities = [
        selectableAbility([
            'key' => 'finishing_blow',
            'priority' => 10,
            'trigger' => ['type' => 'end_of_turn'],
        ]),
        selectableAbility([
            'key' => 'heavy_strike',
            'priority' => 5,
            'trigger' => ['type' => 'always'],
        ]),
    ];

    $selected = app(SelectEnemyAbility::class)->execute(
        $enemy,
        $abilities,
        'normal',
    );

    expect($selected['key'])->toBe('heavy_strike');
});
