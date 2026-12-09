<?php

namespace App\Actions\Game\Expeditions;

class EnemyCatalog
{
    /**
     * @return array<int, array{
     *     name: string,
     *     current_health: int,
     *     max_health: int,
     *     attack: int,
     *     defense: int,
     *     experience_reward: int,
     *     gold_reward: int
     * }>
     */
    public function all(): array
    {
        return [
            [
                'name' => 'Cave Goblin',
                'current_health' => 30,
                'max_health' => 30,
                'attack' => 6,
                'defense' => 2,
                'experience_reward' => 25,
                'gold_reward' => 10,
            ],
            [
                'name' => 'Dungeon Skeleton',
                'current_health' => 40,
                'max_health' => 40,
                'attack' => 8,
                'defense' => 1,
                'experience_reward' => 35,
                'gold_reward' => 15,
            ],
            [
                'name' => 'Cave Brute',
                'current_health' => 60,
                'max_health' => 60,
                'attack' => 9,
                'defense' => 4,
                'experience_reward' => 50,
                'gold_reward' => 25,
            ],
        ];
    }

    /**
     * @return array{
     *     name: string,
     *     current_health: int,
     *     max_health: int,
     *     attack: int,
     *     defense: int,
     *     experience_reward: int,
     *     gold_reward: int
     * }
     */
    public function random(): array
    {
        $enemies = $this->all();

        return $enemies[array_rand($enemies)];
    }
}
