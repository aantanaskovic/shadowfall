<?php

use App\Actions\Game\Hero\CreateHero;
use App\Models\Game;
use App\Models\Hero;
use App\Models\User;
use LogicException;

it('creates a hero for the given game', function () {
    $game = Game::factory()->create();

    $hero = app(CreateHero::class)->handle($game, 'Arthas');

    expect($hero)
        ->toBeInstanceOf(Hero::class)
        ->and($hero->name)->toBe('Arthas')
        ->and($hero->game_id)->toBe($game->id)
        ->and($game->fresh()->hero->is($hero))->toBeTrue();
});

it('creates a hero with the default attributes', function () {
    $game = Game::factory()->create();

    $hero = app(CreateHero::class)->handle($game, 'Arthas');

    expect($hero->level)->toBe(1)
        ->and($hero->current_health)->toBe(100)
        ->and($hero->max_health)->toBe(100)
        ->and($hero->attack)->toBe(10)
        ->and($hero->defense)->toBe(5)
        ->and($hero->experience)->toBe(0)
        ->and($hero->gold)->toBe(0)
        ->and($hero->equipped_weapon)->toBe('iron-sword')
        ->and($hero->equipped_armor)->toBe('leather-armor');
});

it('persists the created hero in the database', function () {
    $game = Game::factory()->create();

    $hero = app(CreateHero::class)->handle($game, 'Arthas');

    $this->assertDatabaseHas('heroes', [
        'id' => $hero->id,
        'game_id' => $game->id,
        'name' => 'Arthas',
    ]);
});

it('does not allow a game to have more than one hero', function () {
    $game = Game::factory()->create();

    $existingHero = Hero::factory()
        ->for($game)
        ->create();

    expect(fn() => app(CreateHero::class)->handle($game, 'Arthas'))
        ->toThrow(LogicException::class);

    expect($game->fresh()->hero->is($existingHero))->toBeTrue()
        ->and(Hero::where('game_id', $game->id)->count())->toBe(1);
});

it('does not modify an existing hero when creation fails', function () {
    $game = Game::factory()->create();

    $existingHero = Hero::factory()
        ->for($game)
        ->create([
            'name' => 'Existing Hero',
            'level' => 5,
            'experience' => 250,
            'gold' => 100,
        ]);

    try {
        app(CreateHero::class)->handle($game, 'Another Hero');
    } catch (LogicException) {
        // Expected.
    }

    $existingHero->refresh();

    expect($existingHero->name)->toBe('Existing Hero')
        ->and($existingHero->level)->toBe(5)
        ->and($existingHero->experience)->toBe(250)
        ->and($existingHero->gold)->toBe(100);
});

it('allows different games to have their own heroes', function () {
    $firstGame = Game::factory()->create();
    $secondGame = Game::factory()->create();

    $firstHero = app(CreateHero::class)->handle($firstGame, 'Arthas');
    $secondHero = app(CreateHero::class)->handle($secondGame, 'Jaina');

    expect($firstHero->game_id)->toBe($firstGame->id)
        ->and($secondHero->game_id)->toBe($secondGame->id)
        ->and($firstHero->id)->not->toBe($secondHero->id)
        ->and(Hero::count())->toBe(2);
});

it('creates a hero with starting equipment', function () {
    $user = User::factory()->create();
    $game = Game::factory()->for($user)->create();

    Livewire\Livewire::actingAs($user)
        ->test('pages::game.hero.create')
        ->set('name', 'Arthas')
        ->call('createHero')
        ->assertHasNoErrors()
        ->assertRedirect(route('game.tavern'));

    $hero = $game->fresh()->hero;

    expect($hero->equipped_weapon)->toBe('iron-sword')
        ->and($hero->equipped_armor)->toBe('leather-armor');
});

it('creates a hero with increased base attributes on easy difficulty', function () {
    $game = Game::factory()->create([
        'settings' => [
            'difficulty' => 'easy',
            'restore_health_after_battle' => true,
        ],
    ]);

    $hero = app(CreateHero::class)->handle($game, 'Arthas');

    expect($hero->attack)->toBe(12)
        ->and($hero->defense)->toBe(6);
});

it('creates a hero with reduced base attributes on hard difficulty', function () {
    $game = Game::factory()->create([
        'settings' => [
            'difficulty' => 'hard',
            'restore_health_after_battle' => true,
        ],
    ]);

    $hero = app(CreateHero::class)->handle($game, 'Arthas');

    expect($hero->attack)->toBe(8)
        ->and($hero->defense)->toBe(4);
});
