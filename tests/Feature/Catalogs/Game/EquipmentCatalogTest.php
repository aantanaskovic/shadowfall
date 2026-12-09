<?php

use App\Catalogs\Game\EquipmentCatalog;
use InvalidArgumentException;

it('returns all equipment', function () {
    expect(EquipmentCatalog::all())
        ->toHaveCount(8)
        ->toHaveKeys([
            'iron-sword',
            'leather-armor',
            'wardens-edge',
            'ironclad-armor',
            'dreadfang',
            'dreadguard',
            'soulreaper',
            'aegis-of-eternity',
        ]);
});

it('returns the correct weapon data', function (
    string $slug,
    string $name,
    string $image,
    int $attackBonus,
    int $damageBonus,
    array $bonuses,
) {
    $equipment = EquipmentCatalog::get($slug);

    expect($equipment['type'])->toBe('weapon')
        ->and($equipment['name'])->toBe($name)
        ->and($equipment['image'])->toBe($image)
        ->and($equipment['attack_bonus'])->toBe($attackBonus)
        ->and($equipment['defense_bonus'])->toBe(0)
        ->and($equipment['damage_bonus'])->toBe($damageBonus)
        ->and($equipment['max_health_bonus'])->toBe(0)
        ->and($equipment['bonuses'])->toBe($bonuses);
})->with([
    'iron sword' => [
        'iron-sword',
        'Iron Sword',
        'images/equipment/iron-sword.png',
        2,
        0,
        ['+2 Attack'],
    ],
    'wardens edge' => [
        'wardens-edge',
        "Warden's Edge",
        'images/equipment/wardens-edge.png',
        4,
        0,
        ['+4 Attack'],
    ],
    'dreadfang' => [
        'dreadfang',
        'Dreadfang',
        'images/equipment/dreadfang.png',
        6,
        20,
        ['+6 Attack', '+20% Damage'],
    ],
    'soulreaper' => [
        'soulreaper',
        'Soulreaper',
        'images/equipment/soulreaper.png',
        10,
        50,
        ['+10 Attack', '+50% Damage'],
    ],
]);

it('returns the correct armor data', function (
    string $slug,
    string $name,
    string $image,
    int $defenseBonus,
    int $healthBonus,
    array $bonuses,
) {
    $equipment = EquipmentCatalog::get($slug);

    expect($equipment['type'])->toBe('armor')
        ->and($equipment['name'])->toBe($name)
        ->and($equipment['image'])->toBe($image)
        ->and($equipment['attack_bonus'])->toBe(0)
        ->and($equipment['defense_bonus'])->toBe($defenseBonus)
        ->and($equipment['damage_bonus'])->toBe(0)
        ->and($equipment['max_health_bonus'])->toBe($healthBonus)
        ->and($equipment['bonuses'])->toBe($bonuses);
})->with([
    'leather armor' => [
        'leather-armor',
        'Leather Armor',
        'images/equipment/leather-armor.png',
        1,
        0,
        ['+1 Defense'],
    ],
    'ironclad armor' => [
        'ironclad-armor',
        'Ironclad Armor',
        'images/equipment/ironclad-armor.png',
        2,
        0,
        ['+2 Defense'],
    ],
    'dreadguard' => [
        'dreadguard',
        'Dreadguard',
        'images/equipment/dreadguard.png',
        3,
        20,
        ['+3 Defense', '+20% Maximum Health'],
    ],
    'aegis of eternity' => [
        'aegis-of-eternity',
        'Aegis of Eternity',
        'images/equipment/aegis-of-eternity.png',
        5,
        50,
        ['+5 Defense', '+50% Maximum Health'],
    ],
]);

it('throws an exception for unknown equipment', function () {
    EquipmentCatalog::get('unknown-equipment');
})->throws(InvalidArgumentException::class, 'Unknown equipment: unknown-equipment');
