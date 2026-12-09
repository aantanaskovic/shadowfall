<?php

use App\Actions\Game\Combat\DetermineAttackOutcome;
use InvalidArgumentException;

dataset('attack outcomes', [
    'critical hit' => [1, 'critical_hit', 2.0],
    'perfect strike' => [11, 'perfect_strike', 1.5],
    'heavy strike' => [21, 'heavy_strike', 1.25],
    'normal hit' => [36, 'normal_hit', 1.0],
    'awkward attack' => [66, 'awkward_attack', 0.6],
    'deflected attack' => [81, 'deflected_attack', 0.3],
    'miss' => [91, 'miss', 0.0],
]);

it('determines the correct attack outcome for each roll', function (
    int $roll,
    string $expectedOutcome,
    float $expectedMultiplier,
) {
    $result = app(DetermineAttackOutcome::class)->execute($roll);

    expect($result['outcome'])->toBe($expectedOutcome)
        ->and($result['damage_multiplier'])->toBe($expectedMultiplier);
})->with('attack outcomes');

it('uses one consistent attack outcome distribution', function () {
    $action = app(DetermineAttackOutcome::class);

    $outcomes = [];

    for ($roll = 1; $roll <= 100; $roll++) {
        $result = $action->execute($roll);

        $outcomes[$result['outcome']] = ($outcomes[$result['outcome']] ?? 0) + 1;
    }

    expect($outcomes)->toBe([
        'critical_hit' => 10,
        'perfect_strike' => 10,
        'heavy_strike' => 15,
        'normal_hit' => 30,
        'awkward_attack' => 15,
        'deflected_attack' => 10,
        'miss' => 10,
    ]);
});

it('rejects rolls outside the range of 1 to 100', function (int $roll) {
    app(DetermineAttackOutcome::class)->execute($roll);
})->with([
    'zero' => [0],
    'above maximum' => [101],
])->throws(InvalidArgumentException::class);
