<?php

namespace App\Catalogs\Game;

class EnemyCatalog
{
    /**
     * @return array<int, array{
     *     key: string,
     *     name: string,
     *     max_health: int,
     *     attack: int,
     *     defense: int,
     *     experience_reward: int,
     *     gold_reward: int
     * }>
     */
    public static function all(): array
    {
        return [
            [
                'key' => 'cave_goblin',
                'name' => 'Cave Goblin',
                'max_health' => 30,
                'attack' => 6,
                'defense' => 2,
                'experience_reward' => 25,
                'gold_reward' => 10,
            ],
            [
                'key' => 'dungeon_skeleton',
                'name' => 'Dungeon Skeleton',
                'max_health' => 40,
                'attack' => 8,
                'defense' => 1,
                'experience_reward' => 35,
                'gold_reward' => 15,
            ],
            [
                'key' => 'cave_brute',
                'name' => 'Cave Brute',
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
     *     key: string,
     *     name: string,
     *     max_health: int,
     *     attack: int,
     *     defense: int,
     *     experience_reward: int,
     *     gold_reward: int
     * }
     */
    public static function random(): array
    {
        $enemies = self::all();

        return $enemies[array_rand($enemies)];
    }
}
