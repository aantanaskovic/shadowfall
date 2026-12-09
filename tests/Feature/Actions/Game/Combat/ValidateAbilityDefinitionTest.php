<?php

use App\Actions\Game\Combat\ValidateAbilityDefinition;
use InvalidArgumentException;

function validActiveAbility(array $overrides = []): array
{
    return array_replace([
        'key' => 'heavy_strike',
        'name' => 'Heavy Strike',
        'type' => 'active',
        'description' => 'Performs a powerful attack.',
        'effect' => 'damage',
        'parameters' => [
            'multiplier' => 1.5,
        ],
        'priority' => 80,
        'trigger' => [
            'type' => 'always',
        ],
        'chance' => 100,
        'cooldown' => 2,
    ], $overrides);
}

function validPassiveAbility(array $overrides = []): array
{
    return [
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
        ...$overrides,
    ];
}

it('accepts a valid active ability', function () {
    app(ValidateAbilityDefinition::class)->execute(
        validActiveAbility(),
    );

    expect(true)->toBeTrue();
});

it('accepts a valid passive ability', function () {
    app(ValidateAbilityDefinition::class)->execute(
        validPassiveAbility(),
    );

    expect(true)->toBeTrue();
});

it('rejects a missing required field', function (string $field) {
    $ability = validActiveAbility();

    unset($ability[$field]);

    app(ValidateAbilityDefinition::class)->execute($ability);
})->with([
    'key',
    'name',
    'type',
    'description',
    'effect',
    'parameters',
    'priority',
    'trigger',
    'chance',
    'cooldown',
])->throws(InvalidArgumentException::class);

it('rejects an unsupported ability type', function () {
    $ability = validActiveAbility([
        'type' => 'defensive',
    ]);

    app(ValidateAbilityDefinition::class)->execute($ability);
})->throws(InvalidArgumentException::class);

it('rejects an unsupported effect', function () {
    $ability = validActiveAbility([
        'effect' => 'teleport',
    ]);

    app(ValidateAbilityDefinition::class)->execute($ability);
})->throws(InvalidArgumentException::class);

it('rejects an empty ability key', function () {
    $ability = validActiveAbility([
        'key' => '',
    ]);

    app(ValidateAbilityDefinition::class)->execute($ability);
})->throws(InvalidArgumentException::class);

it('rejects an empty ability name', function () {
    $ability = validActiveAbility([
        'name' => '',
    ]);

    app(ValidateAbilityDefinition::class)->execute($ability);
})->throws(InvalidArgumentException::class);

it('rejects an invalid priority', function (mixed $priority) {
    $ability = validActiveAbility([
        'priority' => $priority,
    ]);

    app(ValidateAbilityDefinition::class)->execute($ability);
})->with([
    0,
    -1,
    1.5,
    'high',
])->throws(InvalidArgumentException::class);

it('rejects a chance outside the allowed range', function (mixed $chance) {
    $ability = validActiveAbility([
        'chance' => $chance,
    ]);

    app(ValidateAbilityDefinition::class)->execute($ability);
})->with([
    0,
    101,
    -1,
    1.5,
    'often',
])->throws(InvalidArgumentException::class);

it('rejects a negative cooldown', function (mixed $cooldown) {
    $ability = validActiveAbility([
        'cooldown' => $cooldown,
    ]);

    app(ValidateAbilityDefinition::class)->execute($ability);
})->with([
    -1,
    1.5,
    'two',
])->throws(InvalidArgumentException::class);

it('rejects an active ability without priority', function () {
    $ability = validActiveAbility();

    unset($ability['priority']);

    app(ValidateAbilityDefinition::class)->execute($ability);
})->throws(InvalidArgumentException::class);

it('rejects an active ability without chance', function () {
    $ability = validActiveAbility();

    unset($ability['chance']);

    app(ValidateAbilityDefinition::class)->execute($ability);
})->throws(InvalidArgumentException::class);

it('rejects an active ability without cooldown', function () {
    $ability = validActiveAbility();

    unset($ability['cooldown']);

    app(ValidateAbilityDefinition::class)->execute($ability);
})->throws(InvalidArgumentException::class);

it('does not require active ability fields for passive abilities', function () {
    app(ValidateAbilityDefinition::class)->execute(
        validPassiveAbility(),
    );

    expect(true)->toBeTrue();
});

it('rejects parameters that are not an array', function (mixed $parameters) {
    $ability = validActiveAbility([
        'parameters' => $parameters,
    ]);

    app(ValidateAbilityDefinition::class)->execute($ability);
})->with([
    'invalid string' => 'multiplier=1.5',
    'invalid integer' => 10,
    'invalid null' => null,
])->throws(InvalidArgumentException::class);

it('rejects an empty trigger definition', function () {
    $ability = validActiveAbility([
        'trigger' => [],
    ]);

    app(ValidateAbilityDefinition::class)->execute($ability);
})->throws(InvalidArgumentException::class);

it('rejects a trigger without a type', function () {
    $ability = validActiveAbility([
        'trigger' => ['value' => 30],
    ]);

    app(ValidateAbilityDefinition::class)->execute($ability);
})->throws(InvalidArgumentException::class);

it('rejects an unsupported trigger type', function () {
    $ability = validActiveAbility([
        'trigger' => ['type' => 'unknown'],
    ]);

    app(ValidateAbilityDefinition::class)->execute($ability);
})->throws(InvalidArgumentException::class);

it('validates effect parameters when validating an ability', function (
    string $effect,
    array $parameters,
) {
    $ability = validActiveAbility([
        'effect' => $effect,
        'parameters' => $parameters,
    ]);

    app(ValidateAbilityDefinition::class)->execute($ability);
})->with([
    'damage' => ['damage', ['multiplier' => 0]],
    'damage over time' => ['damage_over_time', ['amount' => 10]],
    'debuff' => ['debuff', [
        'stat' => 'health',
        'amount' => 5,
        'duration' => 2,
    ]],
    'heal' => ['heal', ['amount' => -10]],
    'lifesteal' => ['lifesteal', ['percentage' => 101]],
    'control' => ['control', [
        'type' => 'freeze',
        'duration' => 1,
    ]],
    'buff' => ['buff', [
        'stat' => 'health',
        'amount' => 5,
    ]],
])->throws(InvalidArgumentException::class);

it('accepts a valid passive ability with a buff effect', function () {
    $ability = validPassiveAbility([
        'key' => 'thick_hide',
        'name' => 'Thick Hide',
        'description' => 'Increases defense.',
        'effect' => 'buff',
        'parameters' => [
            'stat' => 'defense',
            'amount' => 5,
        ],
        'trigger' => [
            'type' => 'always',
        ],
    ]);

    app(ValidateAbilityDefinition::class)->execute($ability);

    expect(true)->toBeTrue();
});

it('accepts a valid health below trigger', function () {
    $ability = validActiveAbility([
        'trigger' => [
            'type' => 'health_below',
            'percentage' => 50,
        ],
    ]);

    app(ValidateAbilityDefinition::class)->execute($ability);

    expect(true)->toBeTrue();
});

it('rejects a health below trigger without percentage', function () {
    $ability = validActiveAbility([
        'trigger' => [
            'type' => 'health_below',
        ],
    ]);

    app(ValidateAbilityDefinition::class)->execute($ability);
})->throws(InvalidArgumentException::class);

it('rejects an invalid health below percentage', function (mixed $percentage) {
    $ability = validActiveAbility([
        'trigger' => [
            'type' => 'health_below',
            'percentage' => $percentage,
        ],
    ]);

    app(ValidateAbilityDefinition::class)->execute($ability);
})->with([
    0,
    -1,
    101,
    '50',
    'low',
    null,
])->throws(InvalidArgumentException::class);
