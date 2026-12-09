<?php

use App\Actions\Game\Combat\CanUseAbility;
use App\Models\EncounterEnemy;

function activeAbility(array $overrides = []): array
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

it('allows an ability when it is not on cooldown', function () {
    $enemy = EncounterEnemy::factory()->create();

    $result = app(CanUseAbility::class)->execute(
        $enemy,
        activeAbility(),
    );

    expect($result)->toBeTrue();
});

it('rejects an ability that is on cooldown', function () {
    $enemy = EncounterEnemy::factory()->create([
        'ability_state' => [
            'cooldowns' => ['heavy_strike' => 2],
            'active_effects' => [],
        ],
    ]);

    $result = app(CanUseAbility::class)->execute(
        $enemy,
        activeAbility(),
    );

    expect($result)->toBeFalse();
});

it('allows an ability with an always trigger', function () {
    $enemy = EncounterEnemy::factory()->create();

    $result = app(CanUseAbility::class)->execute(
        $enemy,
        activeAbility([
            'trigger' => ['type' => 'always'],
        ]),
    );

    expect($result)->toBeTrue();
});

it('allows a health below trigger when health is below the threshold', function () {
    $enemy = EncounterEnemy::factory()->create([
        'max_health' => 100,
        'current_health' => 49,
    ]);

    $result = app(CanUseAbility::class)->execute(
        $enemy,
        activeAbility([
            'trigger' => [
                'type' => 'health_below',
                'percentage' => 50,
            ],
        ]),
    );

    expect($result)->toBeTrue();
});

it('rejects a health below trigger when health equals the threshold', function () {
    $enemy = EncounterEnemy::factory()->create([
        'max_health' => 100,
        'current_health' => 50,
    ]);

    $result = app(CanUseAbility::class)->execute(
        $enemy,
        activeAbility([
            'trigger' => [
                'type' => 'health_below',
                'percentage' => 50,
            ],
        ]),
    );

    expect($result)->toBeFalse();
});

it('rejects a health below trigger when health is above the threshold', function () {
    $enemy = EncounterEnemy::factory()->create([
        'max_health' => 100,
        'current_health' => 75,
    ]);

    $result = app(CanUseAbility::class)->execute(
        $enemy,
        activeAbility([
            'trigger' => [
                'type' => 'health_below',
                'percentage' => 50,
            ],
        ]),
    );

    expect($result)->toBeFalse();
});

it('allows an end of turn trigger during the end of turn phase', function () {
    $enemy = EncounterEnemy::factory()->create();

    $result = app(CanUseAbility::class)->execute(
        $enemy,
        activeAbility([
            'trigger' => ['type' => 'end_of_turn'],
        ]),
        'end_of_turn',
    );

    expect($result)->toBeTrue();
});

it('rejects an end of turn trigger during another phase', function () {
    $enemy = EncounterEnemy::factory()->create();

    $result = app(CanUseAbility::class)->execute(
        $enemy,
        activeAbility([
            'trigger' => ['type' => 'end_of_turn'],
        ]),
        'normal',
    );

    expect($result)->toBeFalse();
});

it('rejects passive abilities for active ability selection', function () {
    $enemy = EncounterEnemy::factory()->create();

    $result = app(CanUseAbility::class)->execute(
        $enemy,
        activeAbility([
            'type' => 'passive',
        ]),
    );

    expect($result)->toBeFalse();
});

it('does not allow an ability when its trigger condition is not satisfied', function () {
    $enemy = EncounterEnemy::factory()->create([
        'max_health' => 100,
        'current_health' => 80,
    ]);

    $result = app(CanUseAbility::class)->execute(
        $enemy,
        activeAbility([
            'trigger' => [
                'type' => 'health_below',
                'percentage' => 30,
            ],
        ]),
    );

    expect($result)->toBeFalse();
});
