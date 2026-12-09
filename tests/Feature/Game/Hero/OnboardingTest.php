<?php

use App\Models\Game;
use App\Models\Hero;
use App\Models\User;
use Livewire\Livewire;

it('redirects guests to the login page when opening hero onboarding', function () {
    $this->get(route('game.hero.create'))
        ->assertRedirect(route('login'));
});

it('redirects authenticated users without a game to the game hub', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('game.hero.create'))
        ->assertRedirect(route('game.dashboard'));
});

it('allows a user with a game and without a hero to open onboarding', function () {
    $user = User::factory()->create();

    $user->game()->create();

    $this->actingAs($user)
        ->get(route('game.hero.create'))
        ->assertOk();
});

it('creates a hero with the default statistics for the users game', function () {
    $user = User::factory()->create();

    $game = $user->game()->create();

    $this->actingAs($user);

    Livewire::test('pages::game.hero.create')
        ->set('name', 'Arin')
        ->call('createHero')
        ->assertRedirect(route('game.tavern'));

    $hero = $game->fresh()->hero;

    expect($hero)->not->toBeNull()
        ->and($hero->name)->toBe('Arin')
        ->and($hero->level)->toBe(1)
        ->and($hero->current_health)->toBe(100)
        ->and($hero->max_health)->toBe(100)
        ->and($hero->attack)->toBe(10)
        ->and($hero->defense)->toBe(5)
        ->and($hero->experience)->toBe(0)
        ->and($hero->gold)->toBe(0);
});

it('does not allow a user to create a second hero', function () {
    $user = User::factory()->create();

    $game = $user->game()->create();

    Hero::factory()->for($game)->create();

    $this->actingAs($user)
        ->get(route('game.hero.create'))
        ->assertRedirect(route('game.tavern'));
});

it('redirects a user with an existing hero from onboarding to the tavern', function () {
    $user = User::factory()->create();

    $game = $user->game()->create();

    Hero::factory()->for($game)->create();

    $this->actingAs($user)
        ->get(route('game.hero.create'))
        ->assertRedirect(route('game.tavern'));
});

it('does not create a hero when the name is invalid', function () {
    $user = User::factory()->create();

    $game = $user->game()->create();

    $this->actingAs($user);

    Livewire::test('pages::game.hero.create')
        ->set('name', '')
        ->call('createHero')
        ->assertHasErrors(['name']);

    expect($game->fresh()->hero)->toBeNull();
});

it('does not create a hero if the game is deleted before submission', function () {
    $user = User::factory()->create();

    $game = $user->game()->create();

    $this->actingAs($user);

    $component = Livewire::test('pages::game.hero.create');

    $game->delete();

    $component
        ->set('name', 'Arin')
        ->call('createHero')
        ->assertRedirect(route('game.dashboard'));

    expect(Hero::query()->exists())->toBeFalse();
});

it('does not create a hero for another users game', function () {
    $user = User::factory()->create();
    $anotherUser = User::factory()->create();

    $game = $user->game()->create();
    $anotherGame = $anotherUser->game()->create();

    $this->actingAs($user);

    Livewire::test('pages::game.hero.create')
        ->set('name', 'Arin')
        ->call('createHero');

    expect($game->fresh()->hero)->not->toBeNull()
        ->and($anotherGame->fresh()->hero)->toBeNull();
});

it('validates the hero name length', function (string $name) {
    $user = User::factory()->create();

    $user->game()->create();

    $this->actingAs($user);

    Livewire::test('pages::game.hero.create')
        ->set('name', $name)
        ->call('createHero')
        ->assertHasErrors(['name']);

    expect($user->fresh()->game->hero)->toBeNull();
})->with([
    'too short' => ['A'],
    'too long' => [str_repeat('A', 31)],
]);

it('accepts hero names at the minimum and maximum allowed lengths', function (string $name) {
    $user = User::factory()->create();

    $user->game()->create();

    $this->actingAs($user);

    Livewire::test('pages::game.hero.create')
        ->set('name', $name)
        ->call('createHero')
        ->assertHasNoErrors()
        ->assertRedirect(route('game.tavern'));

    expect($user->fresh()->game->hero->name)->toBe($name);
})->with([
    'minimum length' => ['Al'],
    'maximum length' => [str_repeat('A', 30)],
]);
