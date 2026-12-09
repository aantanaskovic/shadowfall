<?php

use App\Actions\Game\Combat\ApplyAttackOutcome;

dataset('attack outcome damage', [
    'critical hit doubles damage' => ['critical_hit', 8, 16],
    'perfect strike increases damage by fifty percent' => ['perfect_strike', 8, 12],
    'heavy strike increases damage by twenty five percent' => ['heavy_strike', 8, 10],
    'normal hit preserves damage' => ['normal_hit', 8, 8],
    'awkward attack reduces damage' => ['awkward_attack', 8, 5],
    'deflected attack deals reduced damage' => ['deflected_attack', 8, 2],
    'miss deals no damage' => ['miss', 8, 0],
    'non-miss attacks deal at least one damage' => ['deflected_attack', 1, 1],
]);

it('calculates damage according to the attack outcome', function (
    string $outcome,
    int $baseDamage,
    int $expectedDamage,
) {
    expect(app(ApplyAttackOutcome::class)->execute($baseDamage, $outcome))
        ->toBe($expectedDamage);
})->with('attack outcome damage');
