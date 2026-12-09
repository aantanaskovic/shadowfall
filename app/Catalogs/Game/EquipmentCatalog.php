<?php

namespace App\Catalogs\Game;

use InvalidArgumentException;

class EquipmentCatalog
{
    private const EQUIPMENT = [
        'iron-sword' => [
            'type' => 'weapon',
            'name' => 'Iron Sword',
            'image' => 'images/equipment/iron-sword.png',
            'attack_bonus' => 2,
            'defense_bonus' => 0,
            'damage_bonus' => 0,
            'max_health_bonus' => 0,
            'bonuses' => ['+2 Attack'],
        ],
        'leather-armor' => [
            'type' => 'armor',
            'name' => 'Leather Armor',
            'image' => 'images/equipment/leather-armor.png',
            'attack_bonus' => 0,
            'defense_bonus' => 1,
            'damage_bonus' => 0,
            'max_health_bonus' => 0,
            'bonuses' => ['+1 Defense'],
        ],
        'wardens-edge' => [
            'type' => 'weapon',
            'name' => "Warden's Edge",
            'image' => 'images/equipment/wardens-edge.png',
            'attack_bonus' => 4,
            'defense_bonus' => 0,
            'damage_bonus' => 0,
            'max_health_bonus' => 0,
            'bonuses' => ['+4 Attack'],
        ],
        'ironclad-armor' => [
            'type' => 'armor',
            'name' => 'Ironclad Armor',
            'image' => 'images/equipment/ironclad-armor.png',
            'attack_bonus' => 0,
            'defense_bonus' => 2,
            'damage_bonus' => 0,
            'max_health_bonus' => 0,
            'bonuses' => ['+2 Defense'],
        ],
        'dreadfang' => [
            'type' => 'weapon',
            'name' => 'Dreadfang',
            'image' => 'images/equipment/dreadfang.png',
            'attack_bonus' => 6,
            'defense_bonus' => 0,
            'damage_bonus' => 20,
            'max_health_bonus' => 0,
            'bonuses' => ['+6 Attack', '+20% Damage'],
        ],
        'dreadguard' => [
            'type' => 'armor',
            'name' => 'Dreadguard',
            'image' => 'images/equipment/dreadguard.png',
            'attack_bonus' => 0,
            'defense_bonus' => 3,
            'damage_bonus' => 0,
            'max_health_bonus' => 20,
            'bonuses' => ['+3 Defense', '+20% Maximum Health'],
        ],
        'soulreaper' => [
            'type' => 'weapon',
            'name' => 'Soulreaper',
            'image' => 'images/equipment/soulreaper.png',
            'attack_bonus' => 10,
            'defense_bonus' => 0,
            'damage_bonus' => 50,
            'max_health_bonus' => 0,
            'bonuses' => ['+10 Attack', '+50% Damage'],
        ],
        'aegis-of-eternity' => [
            'type' => 'armor',
            'name' => 'Aegis of Eternity',
            'image' => 'images/equipment/aegis-of-eternity.png',
            'attack_bonus' => 0,
            'defense_bonus' => 5,
            'damage_bonus' => 0,
            'max_health_bonus' => 50,
            'bonuses' => ['+5 Defense', '+50% Maximum Health'],
        ],
    ];

    public static function all(): array
    {
        return self::EQUIPMENT;
    }

    public static function get(?string $equipment): ?array
    {
        if ($equipment === null) {
            return null;
        }

        return self::EQUIPMENT[$equipment]
            ?? throw new InvalidArgumentException(
                "Unknown equipment: {$equipment}"
            );
    }
}
