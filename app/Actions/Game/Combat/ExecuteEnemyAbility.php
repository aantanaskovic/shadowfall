<?php

namespace App\Actions\Game\Combat;

use App\Models\EncounterEnemy;
use App\Models\Hero;

class ExecuteEnemyAbility
{
    public function execute(
        EncounterEnemy $enemy,
        Hero $hero,
        array $ability,
    ): int {
        $damage = match ($ability['effect']) {
            'damage' => $this->executeDamage($enemy, $hero, $ability),
            'damage_over_time' => $this->executeDamageOverTime($enemy, $hero, $ability),
            'debuff' => $this->executeDebuff($enemy, $hero, $ability),
            'buff' => $this->executeBuff($enemy, $ability),
            'heal' => $this->executeHeal($enemy, $ability),
            'lifesteal' => $this->executeLifesteal($enemy, $hero, $ability),
            'control' => $this->executeControl($enemy, $hero, $ability),
        };

        app(ManageAbilityCooldowns::class)->set(
            $enemy,
            $ability['key'],
            $ability['cooldown'],
        );

        return $damage;
    }

    private function executeDamage(
        EncounterEnemy $enemy,
        Hero $hero,
        array $ability,
    ): int {
        $effectiveAttack = app(CalculateEffectiveStat::class)->execute(
            $enemy,
            'attack',
        );

        $effectiveDefense = app(CalculateEffectiveStat::class)->execute(
            $hero,
            'defense',
        );

        $damage = app(CalculateDamage::class)->execute(
            (int) ($effectiveAttack * $ability['parameters']['multiplier']),
            $effectiveDefense,
        );

        $hero->current_health = max(0, $hero->current_health - $damage);
        $hero->save();

        return $damage;
    }

    private function executeDamageOverTime(
        EncounterEnemy $enemy,
        Hero $hero,
        array $ability,
    ): int {
        app(ManageActiveEffects::class)->add($hero, [
            'key' => $ability['key'],
            'type' => 'damage_over_time',
            'amount' => $ability['parameters']['amount'],
            'duration' => $ability['parameters']['duration'],
            'source' => $enemy->enemy_key,
        ]);

        return 0;
    }

    private function executeDebuff(
        EncounterEnemy $enemy,
        Hero $hero,
        array $ability,
    ): int {
        app(ManageActiveEffects::class)->add($hero, [
            'key' => $ability['key'],
            'type' => 'debuff',
            'stat' => $ability['parameters']['stat'],
            'amount' => $ability['parameters']['amount'],
            'duration' => $ability['parameters']['duration'],
            'source' => $enemy->enemy_key,
        ]);

        return 0;
    }

    private function executeBuff(
        EncounterEnemy $enemy,
        array $ability,
    ): int {
        app(ManageActiveEffects::class)->add($enemy, [
            'key' => $ability['key'],
            'type' => 'stat_modifier',
            'stat' => $ability['parameters']['stat'],
            'amount' => $ability['parameters']['amount'],
            'duration' => null,
            'source' => $enemy->enemy_key,
            'trigger' => $ability['trigger'],
        ]);

        return 0;
    }

    private function executeHeal(
        EncounterEnemy $enemy,
        array $ability,
    ): int {
        $enemy->current_health = min(
            $enemy->max_health,
            $enemy->current_health + $ability['parameters']['amount'],
        );

        $enemy->save();

        return 0;
    }

    private function executeLifesteal(
        EncounterEnemy $enemy,
        Hero $hero,
        array $ability,
    ): int {
        $damageAbility = $ability;

        $damageAbility['parameters']['multiplier'] = 1;

        $damage = $this->executeDamage($enemy, $hero, $damageAbility);

        $healing = (int) floor(
            $damage * $ability['parameters']['percentage'] / 100,
        );

        $enemy->current_health = min(
            $enemy->max_health,
            $enemy->current_health + $healing,
        );

        $enemy->save();

        return $damage;
    }

    private function executeControl(
        EncounterEnemy $enemy,
        Hero $hero,
        array $ability,
    ): int {
        app(ManageActiveEffects::class)->add($hero, [
            'key' => $ability['key'],
            'type' => 'control',
            'control_type' => $ability['parameters']['type'],
            'duration' => $ability['parameters']['duration'],
            'source' => $enemy->enemy_key,
        ]);

        return 0;
    }
}
