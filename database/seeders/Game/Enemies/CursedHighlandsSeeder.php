<?php

namespace Database\Seeders\Game\Enemies;

use App\Models\EnemyTemplate;
use Illuminate\Database\Seeder;

class CursedHighlandsSeeder extends Seeder
{
    public function run(): void
    {
        $enemies = [
            [
                'slug' => 'frostfang-wolf',
                'name' => 'Frostfang Wolf',
                'max_health' => 85,
                'attack' => 19,
                'defense' => 7,
                'experience_reward' => 85,
                'gold_reward' => 35,
                'abilities' => [
                    [
                        'key' => 'freezing_bite',
                        'name' => 'Freezing Bite',
                        'type' => 'active',
                        'description' => 'Bites its target with icy fangs, weakening its attack.',
                        'effect' => 'debuff',
                        'parameters' => [
                            'stat' => 'attack',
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
                'slug' => 'iceclaw-bear',
                'name' => 'Iceclaw Bear',
                'max_health' => 120,
                'attack' => 21,
                'defense' => 11,
                'experience_reward' => 110,
                'gold_reward' => 45,
                'abilities' => [
                    [
                        'key' => 'glacial_maul',
                        'name' => 'Glacial Maul',
                        'type' => 'active',
                        'description' => 'Delivers a devastating blow with its massive frozen claws.',
                        'effect' => 'damage',
                        'parameters' => [
                            'multiplier' => 1.8,
                        ],
                        'trigger' => [
                            'type' => 'always',
                        ],
                        'priority' => 15,
                        'chance' => 30,
                        'cooldown' => 3,
                    ],
                ],
            ],
            [
                'slug' => 'frozen-revenant',
                'name' => 'Frozen Revenant',
                'max_health' => 95,
                'attack' => 20,
                'defense' => 10,
                'experience_reward' => 100,
                'gold_reward' => 40,
                'abilities' => [
                    [
                        'key' => 'frozen_remains',
                        'name' => 'Frozen Remains',
                        'type' => 'passive',
                        'description' => 'Its frozen body slowly restores its health.',
                        'effect' => 'heal',
                        'parameters' => [
                            'amount' => 5,
                        ],
                        'trigger' => [
                            'type' => 'end_of_turn',
                        ],
                        'cooldown' => 3,
                    ],
                ],
            ],
            [
                'slug' => 'cursed-highlander',
                'name' => 'Cursed Highlander',
                'max_health' => 90,
                'attack' => 22,
                'defense' => 8,
                'experience_reward' => 95,
                'gold_reward' => 38,
                'abilities' => [
                    [
                        'key' => 'curse_fueled_rage',
                        'name' => 'Curse-Fueled Rage',
                        'type' => 'active',
                        'description' => 'Draws upon its curse to increase its attack when badly wounded.',
                        'effect' => 'buff',
                        'parameters' => [
                            'stat' => 'attack',
                            'amount' => 5,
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
                        'key' => 'mountain_hardened',
                        'name' => 'Mountain Hardened',
                        'type' => 'passive',
                        'description' => 'Years in the harsh highlands have strengthened its defenses.',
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
                'slug' => 'frostbound-knight',
                'name' => 'Frostbound Knight',
                'max_health' => 130,
                'attack' => 23,
                'defense' => 14,
                'experience_reward' => 130,
                'gold_reward' => 55,
                'abilities' => [
                    [
                        'key' => 'frozen_cleave',
                        'name' => 'Frozen Cleave',
                        'type' => 'active',
                        'description' => 'Strikes with an icy blade, freezing its target in place.',
                        'effect' => 'control',
                        'parameters' => [
                            'type' => 'stun',
                            'duration' => 1,
                        ],
                        'trigger' => [
                            'type' => 'always',
                        ],
                        'priority' => 15,
                        'chance' => 25,
                        'cooldown' => 4,
                    ],
                    [
                        'key' => 'icebound_armor',
                        'name' => 'Icebound Armor',
                        'type' => 'passive',
                        'description' => 'A layer of enchanted ice reinforces its armor.',
                        'effect' => 'buff',
                        'parameters' => [
                            'stat' => 'defense',
                            'amount' => 5,
                        ],
                        'trigger' => [
                            'type' => 'always',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'rimewing-harpy',
                'name' => 'Rimewing Harpy',
                'max_health' => 80,
                'attack' => 25,
                'defense' => 6,
                'experience_reward' => 105,
                'gold_reward' => 42,
                'abilities' => [
                    [
                        'key' => 'rime_gale',
                        'name' => 'Rime Gale',
                        'type' => 'active',
                        'description' => 'Unleashes a freezing gust that weakens its target.',
                        'effect' => 'debuff',
                        'parameters' => [
                            'stat' => 'attack',
                            'amount' => 4,
                            'duration' => 2,
                        ],
                        'trigger' => [
                            'type' => 'always',
                        ],
                        'priority' => 15,
                        'chance' => 30,
                        'cooldown' => 3,
                    ],
                ],
            ],
            [
                'slug' => 'glacier-troll',
                'name' => 'Glacier Troll',
                'max_health' => 180,
                'attack' => 26,
                'defense' => 16,
                'experience_reward' => 170,
                'gold_reward' => 70,
                'abilities' => [
                    [
                        'key' => 'avalanche_fist',
                        'name' => 'Avalanche Fist',
                        'type' => 'active',
                        'description' => 'Crushes its target with the force of an avalanche.',
                        'effect' => 'damage',
                        'parameters' => [
                            'multiplier' => 2.0,
                        ],
                        'trigger' => [
                            'type' => 'always',
                        ],
                        'priority' => 20,
                        'chance' => 30,
                        'cooldown' => 3,
                    ],
                    [
                        'key' => 'glacial_regeneration',
                        'name' => 'Glacial Regeneration',
                        'type' => 'passive',
                        'description' => 'Its icy nature allows it to regenerate health each turn.',
                        'effect' => 'heal',
                        'parameters' => [
                            'amount' => 8,
                        ],
                        'trigger' => [
                            'type' => 'end_of_turn',
                        ],
                        'cooldown' => 3,
                    ],
                ],
            ],
            [
                'slug' => 'wyrm-of-the-peaks',
                'name' => 'Wyrm of the Peaks',
                'max_health' => 220,
                'attack' => 30,
                'defense' => 18,
                'experience_reward' => 220,
                'gold_reward' => 95,
                'abilities' => [
                    [
                        'key' => 'frost_breath',
                        'name' => 'Frost Breath',
                        'type' => 'active',
                        'description' => 'Unleashes freezing breath that damages its target over time.',
                        'effect' => 'damage_over_time',
                        'parameters' => [
                            'amount' => 6,
                            'duration' => 3,
                        ],
                        'trigger' => [
                            'type' => 'always',
                        ],
                        'priority' => 20,
                        'chance' => 35,
                        'cooldown' => 4,
                    ],
                    [
                        'key' => 'frozen_terror',
                        'name' => 'Frozen Terror',
                        'type' => 'active',
                        'description' => 'Overwhelms its target with freezing terror, leaving it unable to act.',
                        'effect' => 'control',
                        'parameters' => [
                            'type' => 'stun',
                            'duration' => 1,
                        ],
                        'trigger' => [
                            'type' => 'always',
                        ],
                        'priority' => 15,
                        'chance' => 25,
                        'cooldown' => 4,
                    ],
                    [
                        'key' => 'heart_of_ice',
                        'name' => 'Heart of Ice',
                        'type' => 'passive',
                        'description' => 'Its frozen heart grants powerful natural protection.',
                        'effect' => 'buff',
                        'parameters' => [
                            'stat' => 'defense',
                            'amount' => 6,
                        ],
                        'trigger' => [
                            'type' => 'always',
                        ],
                    ],
                ],
            ],
        ];

        foreach ($enemies as $enemy) {
            EnemyTemplate::updateOrCreate(
                ['slug' => $enemy['slug']],
                [
                    ...$enemy,
                    'region_slug' => 'cursed-highlands',
                    'is_active' => true,
                ],
            );
        }
    }
}
