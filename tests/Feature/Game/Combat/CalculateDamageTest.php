<?php

use App\Actions\Game\Combat\CalculateDamage;

it('calculates damage as attack minus defense', function () {
    expect(app(CalculateDamage::class)->execute(10, 3))
        ->toBe(7);
});

it('deals zero damage when defense exceeds attack', function () {
    expect(app(CalculateDamage::class)->execute(5, 10))
        ->toBe(0);
});

it('returns zero damage when attack is equal to defense', function () {
    expect(app(CalculateDamage::class)->execute(10, 10))->toBe(0);
});

it('returns zero damage when defense exceeds attack', function () {
    expect(app(CalculateDamage::class)->execute(5, 10))->toBe(0);
});

it('returns zero damage when attack is zero', function () {
    expect(app(CalculateDamage::class)->execute(0, 0))->toBe(0);
});
