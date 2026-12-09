<?php

namespace App\Actions\Game\World;

use App\Models\Hero;
use App\Models\Target;

class AwardBossEquipment
{
    private const BOSS_TARGETS = [
        'bandit-fortress',
        'ancient-dungeon',
        'crystal-caverns',
        'abandoned-mine',
    ];

    public function execute(Target $target): ?string
    {
        if (! in_array($target->slug, self::BOSS_TARGETS, true)) {
            return null;
        }

        $completedBossCount = Target::query()
            ->where('game_id', $target->game_id)
            ->whereIn('slug', self::BOSS_TARGETS)
            ->where('status', 'completed')
            ->count();

        $equipment = match ($completedBossCount) {
            1 => ['equipped_weapon' => 'wardens-edge'],
            2 => ['equipped_armor' => 'ironclad-armor'],
            3 => ['equipped_weapon' => 'dreadfang'],
            4 => ['equipped_armor' => 'dreadguard'],
            default => null,
        };

        if ($equipment === null) {
            return null;
        }

        $hero = Hero::query()
            ->where('game_id', $target->game_id)
            ->firstOrFail();

        if (isset($equipment['equipped_armor'])) {
            $oldMultiplier = match ($hero->equipped_armor) {
                'dreadguard' => 1.2,
                'aegis-of-eternity' => 1.5,
                default => 1.0,
            };

            $newMultiplier = match ($equipment['equipped_armor']) {
                'dreadguard' => 1.2,
                'aegis-of-eternity' => 1.5,
                default => 1.0,
            };

            $baseMaxHealth = (int) round(
                $hero->max_health / $oldMultiplier,
            );

            $newMaxHealth = (int) round(
                $baseMaxHealth * $newMultiplier,
            );

            $healthPercentage = $hero->max_health > 0
                ? $hero->current_health / $hero->max_health
                : 0;

            $equipment['max_health'] = $newMaxHealth;
            $equipment['current_health'] = (int) round(
                $newMaxHealth * $healthPercentage,
            );
        }

        $hero->update($equipment);

        return $equipment['equipped_weapon']
            ?? $equipment['equipped_armor'];
    }
}
