<?php

namespace App\Actions\Game\Shop;

use App\Models\Hero;
use Illuminate\Validation\ValidationException;

class PurchaseShopEquipment
{
    private const PRICE = 2500;

    private const EQUIPMENT = [
        'soulreaper' => [
            'slot' => 'equipped_weapon',
        ],
        'aegis-of-eternity' => [
            'slot' => 'equipped_armor',
            'health_multiplier' => 1.5,
        ],
    ];

    public function execute(Hero $hero, string $equipment): void
    {
        $definition = self::EQUIPMENT[$equipment] ?? null;

        if ($definition === null) {
            throw ValidationException::withMessages([
                'equipment' => 'This equipment is not available in the shop.',
            ]);
        }

        $slot = $definition['slot'];

        if ($hero->{$slot} === $equipment) {
            throw ValidationException::withMessages([
                'equipment' => 'You already have this equipment equipped.',
            ]);
        }

        if ($hero->gold < self::PRICE) {
            throw ValidationException::withMessages([
                'gold' => 'You do not have enough gold.',
            ]);
        }

        $updates = [
            'gold' => $hero->gold - self::PRICE,
            $slot => $equipment,
        ];

        if ($slot === 'equipped_armor') {
            $oldMultiplier = match ($hero->equipped_armor) {
                'dreadguard' => 1.2,
                'aegis-of-eternity' => 1.5,
                default => 1.0,
            };

            $newMultiplier = $definition['health_multiplier'];

            $baseMaxHealth = (int) round(
                $hero->max_health / $oldMultiplier,
            );

            $newMaxHealth = (int) round(
                $baseMaxHealth * $newMultiplier,
            );

            $healthPercentage = $hero->max_health > 0
                ? $hero->current_health / $hero->max_health
                : 0;

            $updates['max_health'] = $newMaxHealth;
            $updates['current_health'] = (int) round(
                $newMaxHealth * $healthPercentage,
            );
        }

        $hero->update($updates);
    }
}
