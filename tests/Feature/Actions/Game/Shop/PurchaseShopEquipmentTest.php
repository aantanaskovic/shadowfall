<?php

use App\Actions\Game\Shop\PurchaseShopEquipment;
use App\Models\Hero;
use Illuminate\Validation\ValidationException;

it('purchases Soulreaper and equips it immediately', function () {
    $hero = Hero::factory()->create([
        'gold' => 3000,
        'equipped_weapon' => 'dreadfang',
        'equipped_armor' => 'ironclad-armor',
    ]);

    app(PurchaseShopEquipment::class)->execute($hero, 'soulreaper');

    $hero->refresh();

    expect($hero->gold)->toBe(500)
        ->and($hero->equipped_weapon)->toBe('soulreaper')
        ->and($hero->equipped_armor)->toBe('ironclad-armor');
});

it('purchases Aegis of Eternity and equips it immediately', function () {
    $hero = Hero::factory()->create([
        'gold' => 3000,
        'current_health' => 50,
        'max_health' => 100,
        'equipped_weapon' => 'dreadfang',
        'equipped_armor' => 'leather-armor',
    ]);

    app(PurchaseShopEquipment::class)->execute($hero, 'aegis-of-eternity');

    $hero->refresh();

    expect($hero->gold)->toBe(500)
        ->and($hero->equipped_weapon)->toBe('dreadfang')
        ->and($hero->equipped_armor)->toBe('aegis-of-eternity')
        ->and($hero->max_health)->toBe(150)
        ->and($hero->current_health)->toBe(75);
});

it('preserves the health percentage when replacing Dreadguard with Aegis of Eternity', function () {
    $hero = Hero::factory()->create([
        'gold' => 2500,
        'current_health' => 60,
        'max_health' => 120,
        'equipped_armor' => 'dreadguard',
    ]);

    app(PurchaseShopEquipment::class)->execute($hero, 'aegis-of-eternity');

    $hero->refresh();

    expect($hero->gold)->toBe(0)
        ->and($hero->max_health)->toBe(150)
        ->and($hero->current_health)->toBe(75);
});

it('does not purchase equipment when the hero has insufficient gold', function () {
    $hero = Hero::factory()->create([
        'gold' => 999,
        'equipped_weapon' => 'dreadfang',
        'equipped_armor' => 'ironclad-armor',
    ]);

    expect(fn() => app(PurchaseShopEquipment::class)
        ->execute($hero, 'soulreaper'))
        ->toThrow(ValidationException::class);

    $hero->refresh();

    expect($hero->gold)->toBe(999)
        ->and($hero->equipped_weapon)->toBe('dreadfang')
        ->and($hero->equipped_armor)->toBe('ironclad-armor');
});

it('does not charge the hero when purchasing already equipped equipment', function () {
    $hero = Hero::factory()->create([
        'gold' => 1500,
        'equipped_weapon' => 'soulreaper',
    ]);

    expect(fn() => app(PurchaseShopEquipment::class)
        ->execute($hero, 'soulreaper'))
        ->toThrow(ValidationException::class);

    $hero->refresh();

    expect($hero->gold)->toBe(1500)
        ->and($hero->equipped_weapon)->toBe('soulreaper');
});

it('rejects unknown shop equipment', function () {
    $hero = Hero::factory()->create([
        'gold' => 1500,
    ]);

    expect(fn() => app(PurchaseShopEquipment::class)
        ->execute($hero, 'unknown-equipment'))
        ->toThrow(ValidationException::class);

    $hero->refresh();

    expect($hero->gold)->toBe(1500);
});
