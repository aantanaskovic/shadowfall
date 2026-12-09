<?php

namespace App\Actions\Game\Shop;

use App\Catalogs\Game\HealingPotionCatalog;
use App\Models\Hero;
use Illuminate\Support\Facades\DB;
use LogicException;

class BuyAndUseHealingPotion
{
    public function execute(Hero $hero, string $potion): Hero
    {
        $potion = HealingPotionCatalog::get($potion);

        return DB::transaction(function () use ($hero, $potion): Hero {
            $hero = Hero::query()
                ->whereKey($hero->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($hero->current_health >= $hero->max_health) {
                throw new LogicException(
                    'Cannot buy a healing potion at maximum health.'
                );
            }

            if ($hero->gold < $potion['price']) {
                throw new LogicException(
                    'Not enough gold to buy this healing potion.'
                );
            }

            $hero->gold -= $potion['price'];

            $hero->current_health = min(
                $hero->max_health,
                $hero->current_health + $potion['healing'],
            );

            $hero->save();

            return $hero;
        });
    }
}
