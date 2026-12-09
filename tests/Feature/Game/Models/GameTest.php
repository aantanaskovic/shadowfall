<?php

use App\Models\Game;
use App\Models\Hero;
use App\Models\User;
use Illuminate\Database\QueryException;

it('belongs to the user who owns it', function () {
    $user = User::factory()->create();

    $game = Game::factory()
        ->for($user)
        ->create();

    expect($game->user->is($user))->toBeTrue();
});

it('allows a user to access their game through the user relationship', function () {
    $user = User::factory()->create();

    $game = Game::factory()
        ->for($user)
        ->create();

    expect($user->game->is($game))->toBeTrue();
});

it('prevents a user from having more than one game', function () {
    $user = User::factory()->create();

    Game::factory()
        ->for($user)
        ->create();

    expect(fn() => Game::factory()
        ->for($user)
        ->create())->toThrow(QueryException::class);
});

it('uses the default game settings', function () {
    $game = Game::factory()->create();

    expect($game->settings)->toBe([
        'difficulty' => 'normal',
        'restore_health_after_battle' => true,
    ]);
});

it('stores and retrieves custom game settings', function () {
    $settings = [
        'difficulty' => 'hard',
        'restore_health_after_battle' => false,
        'sound_enabled' => false,
    ];

    $game = Game::factory()->create([
        'settings' => $settings,
    ]);

    $storedGame = Game::query()->findOrFail($game->id);

    expect($storedGame->settings)->toBe($settings);
});

it('allows a game to have one hero', function () {
    $game = Game::factory()->create();

    $hero = Hero::factory()
        ->for($game)
        ->create();

    expect($game->hero->is($hero))->toBeTrue()
        ->and($hero->game->is($game))->toBeTrue();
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
