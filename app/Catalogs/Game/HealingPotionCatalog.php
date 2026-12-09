<?php

namespace App\Catalogs\Game;

use InvalidArgumentException;

class HealingPotionCatalog
{
    private const POTIONS = [
        'minor' => [
            'name' => 'Minor Healing Potion',
            'healing' => 25,
            'price' => 10,
        ],
        'greater' => [
            'name' => 'Greater Healing Potion',
            'healing' => 50,
            'price' => 18,
        ],
        'superior' => [
            'name' => 'Superior Healing Potion',
            'healing' => 100,
            'price' => 32,
        ],
    ];

    public static function all(): array
    {
        return self::POTIONS;
    }

    public static function get(string $potion): array
    {
        return self::POTIONS[$potion]
            ?? throw new InvalidArgumentException(
                "Unknown healing potion: {$potion}"
            );
    }
}
