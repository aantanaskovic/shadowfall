<?php

use App\Models\Game;
use App\Models\Hero;
use Illuminate\Database\QueryException;

it('creates a hero with the default starting statistics', function () {
    $game = Game::factory()->create();

    $hero = Hero::factory()
        ->for($game)
        ->create();

    expect($hero->level)->toBe(1)
        ->and($hero->current_health)->toBe(100)
        ->and($hero->max_health)->toBe(100)
        ->and($hero->attack)->toBe(10)
        ->and($hero->defense)->toBe(5)
        ->and($hero->experience)->toBe(0)
        ->and($hero->gold)->toBe(0);
});

it('belongs to the game it was created for', function () {
    $game = Game::factory()->create();

    $hero = Hero::factory()
        ->for($game)
        ->create();

    expect($hero->game->is($game))->toBeTrue();
});

it('allows a game to access its hero through the game relationship', function () {
    $game = Game::factory()->create();

    $hero = Hero::factory()
        ->for($game)
        ->create();

    expect($game->hero->is($hero))->toBeTrue();
});

it('persists the hero statistics in the database', function () {
    $game = Game::factory()->create();

    $hero = Hero::factory()
        ->for($game)
        ->create([
            'level' => 3,
            'current_health' => 75,
            'max_health' => 120,
            'attack' => 18,
            'defense' => 9,
            'experience' => 240,
            'gold' => 65,
        ]);

    $storedHero = Hero::query()->findOrFail($hero->id);

    expect($storedHero->game_id)->toBe($game->id)
        ->and($storedHero->level)->toBe(3)
        ->and($storedHero->current_health)->toBe(75)
        ->and($storedHero->max_health)->toBe(120)
        ->and($storedHero->attack)->toBe(18)
        ->and($storedHero->defense)->toBe(9)
        ->and($storedHero->experience)->toBe(240)
        ->and($storedHero->gold)->toBe(65);
});

it('allows different games to have their own heroes', function () {
    $firstGame = Game::factory()->create();
    $secondGame = Game::factory()->create();

    $firstHero = Hero::factory()
        ->for($firstGame)
        ->create();

    $secondHero = Hero::factory()
        ->for($secondGame)
        ->create();

    expect($firstHero->game_id)->toBe($firstGame->id)
        ->and($secondHero->game_id)->toBe($secondGame->id)
        ->and($firstHero->id)->not->toBe($secondHero->id);
});

it('prevents a game from having more than one hero', function () {
    $game = Game::factory()->create();

    Hero::factory()
        ->for($game)
        ->create();

    expect(fn() => Hero::factory()
        ->for($game)
        ->create())->toThrow(QueryException::class);
});
