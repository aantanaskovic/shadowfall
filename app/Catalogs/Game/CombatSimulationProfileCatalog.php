<?php

namespace App\Catalogs\Game;

class CombatSimulationProfileCatalog
{
    public static function all(): array
    {
        return [
            'early' => [
                'label' => 'Early',
                'current_health' => 100,
                'max_health' => 100,
                'attack' => 12,
                'defense' => 5,
                'equipped_weapon' => 'iron-sword',
                'equipped_armor' => 'leather-armor',
            ],
            'mid' => [
                'label' => 'Mid',
                'current_health' => 300,
                'max_health' => 300,
                'attack' => 25,
                'defense' => 15,
                'equipped_weapon' => 'dreadfang',
                'equipped_armor' => 'dreadguard',
            ],
            'late' => [
                'label' => 'Late',
                'current_health' => 750,
                'max_health' => 750,
                'attack' => 45,
                'defense' => 30,
                'equipped_weapon' => 'soulreaper',
                'equipped_armor' => 'aegis-of-eternity',
            ],
        ];
    }
}
