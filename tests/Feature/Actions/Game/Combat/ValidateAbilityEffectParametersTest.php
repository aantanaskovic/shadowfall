<?php

use App\Actions\Game\Combat\ValidateAbilityEffectParameters;
use InvalidArgumentException;

it('accepts valid damage parameters', function () {
    app(ValidateAbilityEffectParameters::class)->execute(
        'damage',
        ['multiplier' => 1.5],
    );

    expect(true)->toBeTrue();
});

it('accepts valid damage over time parameters', function () {
    app(ValidateAbilityEffectParameters::class)->execute(
        'damage_over_time',
        [
            'amount' => 10,
            'duration' => 3,
        ],
    );

    expect(true)->toBeTrue();
});

it('accepts valid debuff parameters', function () {
    app(ValidateAbilityEffectParameters::class)->execute(
        'debuff',
        [
            'stat' => 'attack',
            'amount' => 5,
            'duration' => 2,
        ],
    );

    expect(true)->toBeTrue();
});

it('accepts valid heal parameters', function () {
    app(ValidateAbilityEffectParameters::class)->execute(
        'heal',
        ['amount' => 25],
    );

    expect(true)->toBeTrue();
});

it('accepts valid lifesteal parameters', function () {
    app(ValidateAbilityEffectParameters::class)->execute(
        'lifesteal',
        ['percentage' => 30],
    );

    expect(true)->toBeTrue();
});

it('accepts valid control parameters', function () {
    app(ValidateAbilityEffectParameters::class)->execute(
        'control',
        [
            'type' => 'stun',
            'duration' => 1,
        ],
    );

    expect(true)->toBeTrue();
});

it('rejects missing required parameters', function (string $effect, array $parameters) {
    app(ValidateAbilityEffectParameters::class)->execute(
        $effect,
        $parameters,
    );
})->with([
    'damage multiplier' => ['damage', []],
    'damage over time amount' => ['damage_over_time', ['duration' => 3]],
    'damage over time duration' => ['damage_over_time', ['amount' => 10]],
    'debuff stat' => ['debuff', ['amount' => 5, 'duration' => 2]],
    'debuff amount' => ['debuff', ['stat' => 'attack', 'duration' => 2]],
    'debuff duration' => ['debuff', ['stat' => 'attack', 'amount' => 5]],
    'heal amount' => ['heal', []],
    'lifesteal percentage' => ['lifesteal', []],
    'control type' => ['control', ['duration' => 1]],
    'control duration' => ['control', ['type' => 'stun']],
    'buff stat' => ['buff', ['amount' => 5]],
    'buff amount' => ['buff', ['stat' => 'defense']],
])->throws(InvalidArgumentException::class);

it('rejects non-positive damage multipliers', function (mixed $multiplier) {
    app(ValidateAbilityEffectParameters::class)->execute(
        'damage',
        ['multiplier' => $multiplier],
    );
})->with([
    0,
    -1,
    -1.5,
])->throws(InvalidArgumentException::class);

it('rejects non-positive damage over time values', function (string $field, mixed $value) {
    app(ValidateAbilityEffectParameters::class)->execute(
        'damage_over_time',
        [
            'amount' => 10,
            'duration' => 3,
            $field => $value,
        ],
    );
})->with([
    'zero amount' => ['amount', 0],
    'negative amount' => ['amount', -5],
    'zero duration' => ['duration', 0],
    'negative duration' => ['duration', -2],
])->throws(InvalidArgumentException::class);

it('rejects unsupported debuff stats', function (string $stat) {
    app(ValidateAbilityEffectParameters::class)->execute(
        'debuff',
        [
            'stat' => $stat,
            'amount' => 5,
            'duration' => 2,
        ],
    );
})->with([
    'health',
    'speed',
    'mana',
    '',
])->throws(InvalidArgumentException::class);

it('rejects invalid debuff amounts and durations', function (string $field, mixed $value) {
    app(ValidateAbilityEffectParameters::class)->execute(
        'debuff',
        [
            'stat' => 'attack',
            'amount' => 5,
            'duration' => 2,
            $field => $value,
        ],
    );
})->with([
    'zero amount' => ['amount', 0],
    'negative amount' => ['amount', -5],
    'zero duration' => ['duration', 0],
    'negative duration' => ['duration', -2],
])->throws(InvalidArgumentException::class);

it('rejects non-positive heal amounts', function (mixed $amount) {
    app(ValidateAbilityEffectParameters::class)->execute(
        'heal',
        ['amount' => $amount],
    );
})->with([
    0,
    -5,
])->throws(InvalidArgumentException::class);

it('rejects lifesteal percentages outside the allowed range', function (mixed $percentage) {
    app(ValidateAbilityEffectParameters::class)->execute(
        'lifesteal',
        ['percentage' => $percentage],
    );
})->with([
    0,
    101,
    -10,
    1.5,
])->throws(InvalidArgumentException::class);

it('rejects unsupported control types', function (string $type) {
    app(ValidateAbilityEffectParameters::class)->execute(
        'control',
        [
            'type' => $type,
            'duration' => 1,
        ],
    );
})->with([
    'root',
    'freeze',
    'silence',
    '',
])->throws(InvalidArgumentException::class);

it('rejects invalid control durations', function (mixed $duration) {
    app(ValidateAbilityEffectParameters::class)->execute(
        'control',
        [
            'type' => 'stun',
            'duration' => $duration,
        ],
    );
})->with([
    0,
    -1,
    1.5,
])->throws(InvalidArgumentException::class);

it('rejects unknown effect types', function () {
    app(ValidateAbilityEffectParameters::class)->execute(
        'teleport',
        ['destination' => 'forest'],
    );
})->throws(InvalidArgumentException::class);

it('rejects unknown parameters', function (string $effect, array $parameters) {
    app(ValidateAbilityEffectParameters::class)->execute(
        $effect,
        $parameters,
    );
})->with([
    'damage' => ['damage', ['multiplier' => 1.5, 'duration' => 2]],
    'heal' => ['heal', ['amount' => 25, 'percentage' => 50]],
    'lifesteal' => ['lifesteal', ['percentage' => 30, 'amount' => 10]],
    'control' => ['control', ['type' => 'stun', 'duration' => 1, 'chance' => 50]],
    'buff' => ['buff', ['stat' => 'defense', 'amount' => 5, 'duration' => 2]],
])->throws(InvalidArgumentException::class);

it('accepts valid buff parameters', function (string $stat) {
    app(ValidateAbilityEffectParameters::class)->execute(
        'buff',
        [
            'stat' => $stat,
            'amount' => 5,
        ],
    );

    expect(true)->toBeTrue();
})->with([
    'attack',
    'defense',
]);

it('rejects unsupported buff stats', function (string $stat) {
    app(ValidateAbilityEffectParameters::class)->execute(
        'buff',
        [
            'stat' => $stat,
            'amount' => 5,
        ],
    );
})->with([
    'health',
    'speed',
    'mana',
    '',
])->throws(InvalidArgumentException::class);

it('rejects non-positive buff amounts', function (mixed $amount) {
    app(ValidateAbilityEffectParameters::class)->execute(
        'buff',
        [
            'stat' => 'defense',
            'amount' => $amount,
        ],
    );
})->with([
    0,
    -5,
])->throws(InvalidArgumentException::class);
