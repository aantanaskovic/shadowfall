<?php

use App\Actions\Game\Combat\CanExecutePassiveAbility;
use App\Actions\Game\Combat\ManageAbilityCooldowns;
use App\Models\EncounterEnemy;

function passiveAbilityForExecution(array $overrides = []): array
{
    return array_replace([
        'key' => 'regeneration',
        'name' => 'Regeneration',
        'type' => 'passive',
        'description' => 'Restores health.',
        'effect' => 'heal',
        'parameters' => [
            'amount' => 5,
        ],
        'trigger' => [
            'type' => 'end_of_turn',
        ],
    ], $overrides);
}

it('allows an always passive ability at encounter start', function () {
    $enemy = EncounterEnemy::factory()->create();

    expect(app(CanExecutePassiveAbility::class)->execute(
        $enemy,
        passiveAbilityForExecution([
            'trigger' => ['type' => 'always'],
        ]),
        'encounter_start',
    ))->toBeTrue();
});

it('does not allow an always passive ability outside encounter start', function () {
    $enemy = EncounterEnemy::factory()->create();

    expect(app(CanExecutePassiveAbility::class)->execute(
        $enemy,
        passiveAbilityForExecution([
            'trigger' => ['type' => 'always'],
        ]),
        'start_of_turn',
    ))->toBeFalse();
});

it('allows an end of turn passive ability at the end of its owners turn', function () {
    $enemy = EncounterEnemy::factory()->create();

    expect(app(CanExecutePassiveAbility::class)->execute(
        $enemy,
        passiveAbilityForExecution(),
        'end_of_turn',
    ))->toBeTrue();
});

it('does not allow an end of turn passive ability during another phase', function () {
    $enemy = EncounterEnemy::factory()->create();

    expect(app(CanExecutePassiveAbility::class)->execute(
        $enemy,
        passiveAbilityForExecution(),
        'start_of_turn',
    ))->toBeFalse();
});

it('allows a health below passive ability when health is below its threshold', function () {
    $enemy = EncounterEnemy::factory()->create([
        'current_health' => 49,
        'max_health' => 100,
    ]);

    expect(app(CanExecutePassiveAbility::class)->execute(
        $enemy,
        passiveAbilityForExecution([
            'trigger' => [
                'type' => 'health_below',
                'percentage' => 50,
            ],
        ]),
        'start_of_turn',
    ))->toBeTrue();
});

it('does not allow a health below passive ability at the exact threshold', function () {
    $enemy = EncounterEnemy::factory()->create([
        'current_health' => 50,
        'max_health' => 100,
    ]);

    expect(app(CanExecutePassiveAbility::class)->execute(
        $enemy,
        passiveAbilityForExecution([
            'trigger' => [
                'type' => 'health_below',
                'percentage' => 50,
            ],
        ]),
        'start_of_turn',
    ))->toBeFalse();
});

it('does not allow a health below passive ability during another phase', function () {
    $enemy = EncounterEnemy::factory()->create([
        'current_health' => 25,
        'max_health' => 100,
    ]);

    expect(app(CanExecutePassiveAbility::class)->execute(
        $enemy,
        passiveAbilityForExecution([
            'trigger' => [
                'type' => 'health_below',
                'percentage' => 50,
            ],
        ]),
        'end_of_turn',
    ))->toBeFalse();
});

it('does not execute active abilities as passive abilities', function () {
    $enemy = EncounterEnemy::factory()->create();

    expect(app(CanExecutePassiveAbility::class)->execute(
        $enemy,
        passiveAbilityForExecution([
            'type' => 'active',
        ]),
        'end_of_turn',
    ))->toBeFalse();
});

it('does not allow a passive ability while it is on cooldown', function () {
    $enemy = EncounterEnemy::factory()->create();

    app(ManageAbilityCooldowns::class)->set(
        $enemy,
        'regeneration',
        3,
    );

    expect(app(CanExecutePassiveAbility::class)->execute(
        $enemy,
        passiveAbilityForExecution(),
        'end_of_turn',
    ))->toBeFalse();
});

it('allows a passive ability after its cooldown expires', function () {
    $enemy = EncounterEnemy::factory()->create();

    $cooldowns = app(ManageAbilityCooldowns::class);

    $cooldowns->set($enemy, 'regeneration', 1);
    $cooldowns->decrement($enemy);

    expect(app(CanExecutePassiveAbility::class)->execute(
        $enemy,
        passiveAbilityForExecution(),
        'end_of_turn',
    ))->toBeTrue();
});
