<?php

use App\Models\Game;
use App\Models\Hero;
use App\Models\User;
use Livewire\Livewire;

function createShopTestContext(array $heroAttributes = []): array
{
    $user = User::factory()->create();

    $game = Game::factory()
        ->for($user)
        ->create();

    $hero = $game->hero()->create(array_merge([
        'name' => 'Aldric',
        'level' => 1,
        'current_health' => 40,
        'max_health' => 100,
        'attack' => 10,
        'defense' => 5,
        'experience' => 0,
        'gold' => 100,
    ], $heroAttributes));

    return [$user, $hero];
}

it('displays the healing and equipment shop categories', function () {
    [$user] = createShopTestContext();

    Livewire::actingAs($user)
        ->test('pages::game.shop')
        ->assertSee('Healing Potions')
        ->assertSee('Equipment')
        ->assertSee('Soulreaper')
        ->assertSee('Aegis of Eternity')
        ->assertDontSee('Weapons')
        ->assertDontSee('Misc');
});

it('displays all healing potions with their prices and healing values', function () {
    $user = User::factory()->create();

    $game = Game::factory()
        ->for($user)
        ->create();

    $game->hero()->create([
        'name' => 'Aldric',
        'level' => 1,
        'current_health' => 50,
        'max_health' => 100,
        'attack' => 10,
        'defense' => 5,
        'experience' => 0,
        'gold' => 100,
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.shop')
        ->assertSee('Minor Healing Potion')
        ->assertSee('25 HP')
        ->assertSee('10 Gold')
        ->assertSee('Greater Healing Potion')
        ->assertSee('50 HP')
        ->assertSee('18 Gold')
        ->assertSee('Superior Healing Potion')
        ->assertSee('100 HP')
        ->assertSee('32 Gold');
});

it('displays the heroes current health and gold', function () {
    $user = User::factory()->create();

    $game = Game::factory()
        ->for($user)
        ->create();

    $game->hero()->create([
        'name' => 'Aldric',
        'level' => 1,
        'current_health' => 65,
        'max_health' => 100,
        'attack' => 10,
        'defense' => 5,
        'experience' => 0,
        'gold' => 75,
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.shop')
        ->assertSee('Aldric')
        ->assertSee('65')
        ->assertSee('100')
        ->assertSee('75');
});

it('buys and consumes a minor healing potion', function () {
    [$user, $hero] = createShopTestContext();

    Livewire::actingAs($user)
        ->test('pages::game.shop')
        ->call('buyPotion', 'minor')
        ->assertDispatched(
            'shop-notification',
            message: 'Healing potion purchased and consumed successfully.',
            type: 'success',
        );

    $hero->refresh();

    expect($hero->current_health)->toBe(65)
        ->and($hero->gold)->toBe(90);
});

it('buys and consumes a greater healing potion', function () {
    [$user, $hero] = createShopTestContext();

    Livewire::actingAs($user)
        ->test('pages::game.shop')
        ->call('buyPotion', 'greater')
        ->assertDispatched(
            'shop-notification',
            message: 'Healing potion purchased and consumed successfully.',
            type: 'success',
        );

    $hero->refresh();

    expect($hero->current_health)->toBe(90)
        ->and($hero->gold)->toBe(82);
});

it('buys and consumes a superior healing potion without exceeding maximum health', function () {
    [$user, $hero] = createShopTestContext();

    Livewire::actingAs($user)
        ->test('pages::game.shop')
        ->call('buyPotion', 'superior')
        ->assertDispatched(
            'shop-notification',
            message: 'Healing potion purchased and consumed successfully.',
            type: 'success',
        );

    $hero->refresh();

    expect($hero->current_health)->toBe(100)
        ->and($hero->gold)->toBe(68);
});

it('does not buy a healing potion when the hero has insufficient gold', function () {
    [$user, $hero] = createShopTestContext([
        'gold' => 5,
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.shop')
        ->call('buyPotion', 'minor')
        ->assertDispatched(
            'shop-notification',
            message: 'Not enough gold to buy this healing potion.',
            type: 'error',
        );

    $hero->refresh();

    expect($hero->current_health)->toBe(40)
        ->and($hero->gold)->toBe(5);
});

it('does not buy a healing potion when the hero has maximum health', function () {
    [$user, $hero] = createShopTestContext([
        'current_health' => 100,
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.shop')
        ->call('buyPotion', 'minor')
        ->assertDispatched(
            'shop-notification',
            message: 'Cannot buy a healing potion at maximum health.',
            type: 'error',
        );

    $hero->refresh();

    expect($hero->current_health)->toBe(100)
        ->and($hero->gold)->toBe(100);
});

it('displays the equipment shop with both shop items and their prices', function () {
    $user = User::factory()->create();
    $game = $user->game()->create();

    Hero::factory()->for($game)->create([
        'gold' => 1500,
    ]);

    $this->actingAs($user)
        ->get(route('game.shop'))
        ->assertOk()
        ->assertSee('Equipment')
        ->assertSee('Soulreaper')
        ->assertSee('Aegis of Eternity')
        ->assertSee('2500 Gold');
});

it('allows the hero to purchase Soulreaper from the shop', function () {
    $user = User::factory()->create();
    $game = $user->game()->create();

    $hero = Hero::factory()->for($game)->create([
        'gold' => 3000,
        'equipped_weapon' => 'dreadfang',
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.shop')
        ->call('purchaseEquipment', 'soulreaper')
        ->assertHasNoErrors();

    expect($hero->fresh()->gold)->toBe(500)
        ->and($hero->fresh()->equipped_weapon)->toBe('soulreaper');
});

it('allows the hero to purchase Aegis of Eternity from the shop', function () {
    $user = User::factory()->create();
    $game = $user->game()->create();

    $hero = Hero::factory()->for($game)->create([
        'gold' => 3000,
        'current_health' => 50,
        'max_health' => 100,
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.shop')
        ->call('purchaseEquipment', 'aegis-of-eternity')
        ->assertHasNoErrors();

    expect($hero->fresh()->gold)->toBe(500)
        ->and($hero->fresh()->equipped_armor)->toBe('aegis-of-eternity')
        ->and($hero->fresh()->max_health)->toBe(150)
        ->and($hero->fresh()->current_health)->toBe(75);
});

it('does not allow equipment purchases when the hero has insufficient gold', function () {
    $user = User::factory()->create();
    $game = $user->game()->create();

    $hero = Hero::factory()->for($game)->create([
        'gold' => 500,
        'equipped_weapon' => 'dreadfang',
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.shop')
        ->call('purchaseEquipment', 'soulreaper')
        ->assertHasErrors('gold');

    expect($hero->fresh()->gold)->toBe(500)
        ->and($hero->fresh()->equipped_weapon)->toBe('dreadfang');
});

it('shows equipped status for equipment the hero already owns', function () {
    $user = User::factory()->create();
    $game = $user->game()->create();

    Hero::factory()->for($game)->create([
        'gold' => 1500,
        'equipped_weapon' => 'soulreaper',
        'equipped_armor' => 'aegis-of-eternity',
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.shop')
        ->assertSee('Equipped');
});

it('targets the Soulreaper purchase button independently', function () {
    $user = User::factory()->create();
    $game = $user->game()->create();

    $game->hero()->create([
        'name' => 'Aldric',
        'gold' => 2000,
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.shop')
        ->assertSee(
            'wire:target="purchaseEquipment(\'soulreaper\')"',
            false,
        );
});

it('targets the Aegis of Eternity purchase button independently', function () {
    $user = User::factory()->create();
    $game = $user->game()->create();

    $game->hero()->create([
        'name' => 'Aldric',
        'gold' => 2000,
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.shop')
        ->assertSee(
            'wire:target="purchaseEquipment(\'aegis-of-eternity\')"',
            false,
        );
});
