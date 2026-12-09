<?php

namespace App\Actions\Game\Combat;

use App\Catalogs\Game\EnemyPortraitCatalog;
use App\Models\EncounterEnemy;

class ExecuteEnemyPassiveAbilities
{
    /**
     * @return array<int, array{
     *     type: string,
     *     attacker: string,
     *     enemy_id: int,
     *     name: string,
     *     outcome: string,
     *     damage: int,
     *     heal: int
     * }>
     */
    public function execute(
        EncounterEnemy $enemy,
        string $phase,
    ): array {
        $events = [];

        foreach ($enemy->abilities ?? [] as $ability) {
            if ($ability['type'] !== 'passive') {
                continue;
            }

            $canExecute = app(CanExecutePassiveAbility::class)->execute(
                $enemy,
                $ability,
                $phase,
            );

            if (! $canExecute) {
                continue;
            }

            $healthBefore = $enemy->current_health;

            app(ExecutePassiveAbility::class)->execute(
                $enemy,
                $ability,
            );

            $enemy->refresh();

            if (
                $ability['effect'] === 'heal'
                && ($ability['cooldown'] ?? 0) > 0
                && $enemy->current_health > $healthBefore
            ) {
                app(ManageAbilityCooldowns::class)->set(
                    $enemy,
                    $ability['key'],
                    $ability['cooldown'],
                );
            }

            $events[] = [
                'type' => 'passive',
                'attacker' => 'enemy',
                'enemy_id' => $enemy->id,
                'name' => $ability['name'],
                'enemy_name' => $enemy->name,
                'portrait' => asset(
                    EnemyPortraitCatalog::get($enemy->enemy_key)
                ),
                'ability_name' => $ability['name'],
                'ability_description' => $ability['description'],
                'outcome' => 'passive',
                'damage' => 0,
                'heal' => max(0, $enemy->current_health - $healthBefore),
            ];
        }

        return $events;
    }
}
