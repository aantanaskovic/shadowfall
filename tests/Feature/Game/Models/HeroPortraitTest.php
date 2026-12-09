<?php

use App\Models\Game;
use App\Models\Hero;

it('has a default portrait path', function () {
    $game = Game::factory()->create();

    $hero = Hero::factory()->for($game)->create();

    expect($hero->portrait_path)->toBe('images/heroes/default.png');
});

it('allows a custom portrait path', function () {
    $game = Game::factory()->create();

    $hero = Hero::factory()->for($game)->create([
        'portrait_path' => 'images/heroes/warrior.png',
    ]);

    expect($hero->portrait_path)->toBe('images/heroes/warrior.png');
});
