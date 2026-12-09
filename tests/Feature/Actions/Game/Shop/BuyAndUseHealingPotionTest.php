<?php

use App\Actions\Game\Shop\BuyAndUseHealingPotion;
use App\Models\Game;
use App\Models\Hero;
use LogicException;

it('charges for and consumes a healing potion', function (
    string $potion,
    int $startingHealth,
    int $startingGold,
    int $expectedHealth,
    int $expectedGold,
) {
    $game = Game::factory()->create();

    $hero = Hero::factory()->for($game)->create([
        'current_health' => $startingHealth,
        'max_health' => 100,
        'gold' => $startingGold,
    ]);

    app(BuyAndUseHealingPotion::class)->execute($hero, $potion);

    $hero->refresh();

    expect($hero->current_health)->toBe($expectedHealth)
        ->and($hero->gold)->toBe($expectedGold);
})->with([
    'minor potion' => [
        'minor',
        50,
        50,
        75,
        40,
    ],
    'greater potion' => [
        'greater',
        40,
        50,
        90,
        32,
    ],
    'superior potion' => [
        'superior',
        20,
        50,
        100,
        18,
    ],
]);

it('does not restore health above the maximum health', function () {
    $game = Game::factory()->create();

    $hero = Hero::factory()->for($game)->create([
        'current_health' => 90,
        'max_health' => 100,
        'gold' => 50,
    ]);

    app(BuyAndUseHealingPotion::class)->execute($hero, 'minor');

    $hero->refresh();

    expect($hero->current_health)->toBe(100)
        ->and($hero->gold)->toBe(40);
});

it('does not allow buying a potion without enough gold', function () {
    $game = Game::factory()->create();

    $hero = Hero::factory()->for($game)->create([
        'current_health' => 50,
        'max_health' => 100,
        'gold' => 17,
    ]);

    expect(
        fn() => app(BuyAndUseHealingPotion::class)->execute(
            $hero,
            'greater',
        )
    )->toThrow(LogicException::class);

    $hero->refresh();

    expect($hero->current_health)->toBe(50)
        ->and($hero->gold)->toBe(17);
});

it('does not allow buying a potion at maximum health', function () {
    $game = Game::factory()->create();

    $hero = Hero::factory()->for($game)->create([
        'current_health' => 100,
        'max_health' => 100,
        'gold' => 50,
    ]);

    expect(
        fn() => app(BuyAndUseHealingPotion::class)->execute(
            $hero,
            'minor',
        )
    )->toThrow(LogicException::class);

    $hero->refresh();

    expect($hero->current_health)->toBe(100)
        ->and($hero->gold)->toBe(50);
});
