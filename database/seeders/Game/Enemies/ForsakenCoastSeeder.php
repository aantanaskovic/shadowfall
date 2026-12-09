<?php

namespace Database\Seeders\Game\Enemies;

use App\Models\EnemyTemplate;
use Illuminate\Database\Seeder;

class ForsakenCoastSeeder extends Seeder
{
    public function run(): void
    {
        $enemies = [
            [
                'slug' => 'coastal-bandit',
                'name' => 'Coastal Bandit',
                'max_health' => 35,
                'attack' => 7,
                'defense' => 2,
                'experience_reward' => 20,
                'gold_reward' => 10,
                'abilities' => [
                    [
                        'key' => 'heavy_strike',
                        'name' => 'Heavy Strike',
                        'type' => 'active',
                        'description' => 'Performs a powerful strike that deals increased damage.',
                        'effect' => 'damage',
                        'parameters' => [
                            'multiplier' => 1.5,
                        ],
                        'trigger' => [
                            'type' => 'always',
                        ],
                        'priority' => 10,
                        'chance' => 25,
                        'cooldown' => 2,
                    ],
                ],
            ],
            [
                'slug' => 'bandit-archer',
                'name' => 'Bandit Archer',
                'max_health' => 28,
                'attack' => 10,
                'defense' => 1,
                'experience_reward' => 25,
                'gold_reward' => 12,
                'abilities' => [
                    [
                        'key' => 'piercing_shot',
                        'name' => 'Piercing Shot',
                        'type' => 'active',
                        'description' => 'Fires a precise arrow that weakens the target defense.',
                        'effect' => 'debuff',
                        'parameters' => [
                            'stat' => 'defense',
                            'amount' => 3,
                            'duration' => 2,
                        ],
                        'trigger' => [
                            'type' => 'always',
                        ],
                        'priority' => 10,
                        'chance' => 30,
                        'cooldown' => 3,
                    ],
                ],
            ],
            [
                'slug' => 'bandit-raider',
                'name' => 'Bandit Raider',
                'max_health' => 45,
                'attack' => 9,
                'defense' => 3,
                'experience_reward' => 30,
                'gold_reward' => 15,
                'abilities' => [
                    [
                        'key' => 'battle_fury',
                        'name' => 'Battle Fury',
                        'type' => 'active',
                        'description' => 'Enters a furious state, increasing attack when badly wounded.',
                        'effect' => 'buff',
                        'parameters' => [
                            'stat' => 'attack',
                            'amount' => 4,
                        ],
                        'trigger' => [
                            'type' => 'health_below',
                            'percentage' => 50,
                        ],
                        'priority' => 20,
                        'chance' => 100,
                        'cooldown' => 4,
                    ],
                    [
                        'key' => 'bloodied_resolve',
                        'name' => 'Bloodied Resolve',
                        'type' => 'passive',
                        'description' => 'Grows more dangerous through sheer determination.',
                        'effect' => 'buff',
                        'parameters' => [
                            'stat' => 'attack',
                            'amount' => 2,
                        ],
                        'trigger' => [
                            'type' => 'always',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'drowned-sailor',
                'name' => 'Drowned Sailor',
                'max_health' => 40,
                'attack' => 8,
                'defense' => 3,
                'experience_reward' => 30,
                'gold_reward' => 12,
                'abilities' => [
                    [
                        'key' => 'undying_flesh',
                        'name' => 'Undying Flesh',
                        'type' => 'passive',
                        'description' => 'Slowly regenerates health at the end of each turn.',
                        'effect' => 'heal',
                        'parameters' => [
                            'amount' => 4,
                        ],
                        'trigger' => [
                            'type' => 'end_of_turn',
                        ],
                        'cooldown' => 3,
                    ],
                ],
            ],
            [
                'slug' => 'drowned-corsair',
                'name' => 'Drowned Corsair',
                'max_health' => 55,
                'attack' => 11,
                'defense' => 4,
                'experience_reward' => 40,
                'gold_reward' => 18,
                'abilities' => [
                    [
                        'key' => 'serrated_cut',
                        'name' => 'Serrated Cut',
                        'type' => 'active',
                        'description' => 'Inflicts a deep wound that causes damage over time.',
                        'effect' => 'damage_over_time',
                        'parameters' => [
                            'amount' => 3,
                            'duration' => 3,
                        ],
                        'trigger' => [
                            'type' => 'always',
                        ],
                        'priority' => 10,
                        'chance' => 30,
                        'cooldown' => 3,
                    ],
                ],
            ],
            [
                'slug' => 'shore-stalker',
                'name' => 'Shore Stalker',
                'max_health' => 38,
                'attack' => 10,
                'defense' => 2,
                'experience_reward' => 30,
                'gold_reward' => 12,
                'abilities' => [
                    [
                        'key' => 'ambush',
                        'name' => 'Ambush',
                        'type' => 'active',
                        'description' => 'Strikes suddenly from the shadows with increased damage.',
                        'effect' => 'damage',
                        'parameters' => [
                            'multiplier' => 1.7,
                        ],
                        'trigger' => [
                            'type' => 'always',
                        ],
                        'priority' => 15,
                        'chance' => 30,
                        'cooldown' => 3,
                    ],
                    [
                        'key' => 'evasive_instinct',
                        'name' => 'Evasive Instinct',
                        'type' => 'passive',
                        'description' => 'Uses its instincts to maintain increased defense.',
                        'effect' => 'buff',
                        'parameters' => [
                            'stat' => 'defense',
                            'amount' => 3,
                        ],
                        'trigger' => [
                            'type' => 'always',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'saltwater-horror',
                'name' => 'Saltwater Horror',
                'max_health' => 70,
                'attack' => 13,
                'defense' => 5,
                'experience_reward' => 55,
                'gold_reward' => 25,
                'abilities' => [
                    [
                        'key' => 'crushing_tentacle',
                        'name' => 'Crushing Tentacle',
                        'type' => 'active',
                        'description' => 'Uses a crushing tentacle to stun its opponent.',
                        'effect' => 'control',
                        'parameters' => [
                            'type' => 'stun',
                            'duration' => 1,
                        ],
                        'trigger' => [
                            'type' => 'always',
                        ],
                        'priority' => 20,
                        'chance' => 25,
                        'cooldown' => 4,
                    ],
                    [
                        'key' => 'regenerative_flesh',
                        'name' => 'Regenerative Flesh',
                        'type' => 'passive',
                        'description' => 'Regenerates its flesh and restores health each turn.',
                        'effect' => 'heal',
                        'parameters' => [
                            'amount' => 6,
                        ],
                        'trigger' => [
                            'type' => 'end_of_turn',
                        ],
                        'cooldown' => 3,
                    ],
                ],
            ],
            [
                'slug' => 'reef-serpent',
                'name' => 'Reef Serpent',
                'max_health' => 50,
                'attack' => 14,
                'defense' => 2,
                'experience_reward' => 45,
                'gold_reward' => 20,
                'abilities' => [
                    [
                        'key' => 'venomous_bite',
                        'name' => 'Venomous Bite',
                        'type' => 'active',
                        'description' => 'Injects venom that continues damaging its victim.',
                        'effect' => 'damage_over_time',
                        'parameters' => [
                            'amount' => 5,
                            'duration' => 3,
                        ],
                        'trigger' => [
                            'type' => 'always',
                        ],
                        'priority' => 20,
                        'chance' => 35,
                        'cooldown' => 3,
                    ],
                    [
                        'key' => 'coiling_strike',
                        'name' => 'Coiling Strike',
                        'type' => 'active',
                        'description' => 'Coils around its opponent before striking with increased force.',
                        'effect' => 'damage',
                        'parameters' => [
                            'multiplier' => 1.6,
                        ],
                        'trigger' => [
                            'type' => 'always',
                        ],
                        'priority' => 10,
                        'chance' => 30,
                        'cooldown' => 2,
                    ],
                ],
            ],
        ];

        foreach ($enemies as $enemy) {
            EnemyTemplate::updateOrCreate(
                ['slug' => $enemy['slug']],
                [
                    ...$enemy,
                    'region_slug' => 'forsaken-coast',
                    'is_active' => true,
                ],
            );
        }
    }
}
