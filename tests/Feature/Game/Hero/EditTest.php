<?php

use App\Models\Game;
use App\Models\Hero;
use App\Models\User;
use Livewire\Livewire;

it('redirects guests to the login page when opening hero edit', function () {
    $this->get(route('game.hero.edit'))
        ->assertRedirect(route('login'));
});

it('redirects users without a game to the game hub', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('game.hero.edit'))
        ->assertRedirect(route('game.dashboard'));
});

it('redirects users without a hero to hero creation', function () {
    $user = User::factory()->create();

    $user->game()->create();

    $this->actingAs($user)
        ->get(route('game.hero.edit'))
        ->assertRedirect(route('game.hero.create'));
});

it('allows users with a hero to open the edit form', function () {
    $user = User::factory()->create();

    $game = $user->game()->create();

    Hero::factory()->for($game)->create();

    $this->actingAs($user)
        ->get(route('game.hero.edit'))
        ->assertOk();
});

it('loads the current hero name into the edit form', function () {
    $user = User::factory()->create();

    $game = $user->game()->create();

    Hero::factory()
        ->for($game)
        ->create(['name' => 'Arin']);

    $this->actingAs($user);

    Livewire::test('pages::game.hero.edit')
        ->assertSet('name', 'Arin');
});

it('updates the hero name and redirects to the tavern', function () {
    $user = User::factory()->create();

    $game = $user->game()->create();

    $hero = Hero::factory()
        ->for($game)
        ->create(['name' => 'Arin']);

    $this->actingAs($user);

    Livewire::test('pages::game.hero.edit')
        ->set('name', 'Eldric')
        ->call('updateHero')
        ->assertRedirect(route('game.tavern'));

    expect($hero->fresh()->name)->toBe('Eldric');
});

it('rejects invalid hero names', function (string $name) {
    $user = User::factory()->create();

    $game = $user->game()->create();

    $hero = Hero::factory()
        ->for($game)
        ->create(['name' => 'Arin']);

    $this->actingAs($user);

    Livewire::test('pages::game.hero.edit')
        ->set('name', $name)
        ->call('updateHero')
        ->assertHasErrors(['name']);

    expect($hero->fresh()->name)->toBe('Arin');
})->with([
    'empty name' => '',
    'one character' => 'A',
    'more than thirty characters' => str_repeat('A', 31),
]);

it('preserves the hero statistics when updating the name', function () {
    $user = User::factory()->create();

    $game = $user->game()->create();

    $hero = Hero::factory()
        ->for($game)
        ->create([
            'name' => 'Arin',
            'level' => 7,
            'current_health' => 65,
            'max_health' => 120,
            'attack' => 18,
            'defense' => 12,
            'experience' => 250,
            'gold' => 75,
        ]);

    $this->actingAs($user);

    Livewire::test('pages::game.hero.edit')
        ->set('name', 'Eldric')
        ->call('updateHero')
        ->assertRedirect(route('game.tavern'));

    expect($hero->fresh()->only([
        'name',
        'level',
        'current_health',
        'max_health',
        'attack',
        'defense',
        'experience',
        'gold',
    ]))->toMatchArray([
        'name' => 'Eldric',
        'level' => 7,
        'current_health' => 65,
        'max_health' => 120,
        'attack' => 18,
        'defense' => 12,
        'experience' => 250,
        'gold' => 75,
    ]);
});

it('does not allow a user to edit another users hero', function () {
    $user = User::factory()->create();
    $anotherUser = User::factory()->create();

    $game = $user->game()->create();
    $anotherGame = $anotherUser->game()->create();

    Hero::factory()->for($game)->create(['name' => 'Arin']);

    $anotherHero = Hero::factory()
        ->for($anotherGame)
        ->create(['name' => 'Eldric']);

    $this->actingAs($user);

    Livewire::test('pages::game.hero.edit')
        ->set('name', 'Changed')
        ->call('updateHero');

    expect($anotherHero->fresh()->name)->toBe('Eldric');
});

it('redirects to the game hub if the game is deleted before updating', function () {
    $user = User::factory()->create();

    $game = $user->game()->create();

    Hero::factory()->for($game)->create();

    $this->actingAs($user);

    $component = Livewire::test('pages::game.hero.edit');

    $game->delete();

    $component
        ->set('name', 'Arin')
        ->call('updateHero')
        ->assertRedirect(route('game.dashboard'));
});
