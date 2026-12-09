<?php

namespace Database\Seeders\Game\Enemies;

use App\Models\EnemyTemplate;
use Illuminate\Database\Seeder;

class AshenDominionSeeder extends Seeder
{
    public function run(): void
    {
        $enemies = [
            [
                'slug' => 'ashen-imp',
                'name' => 'Ashen Imp',
                'max_health' => 120,
                'attack' => 25,
                'defense' => 9,
                'experience_reward' => 120,
                'gold_reward' => 45,
                'abilities' => [
                    [
                        'key' => 'ember_bolt',
                        'name' => 'Ember Bolt',
                        'type' => 'active',
                        'description' => 'Hurls a concentrated bolt of fire at its target.',
                        'effect' => 'damage',
                        'parameters' => [
                            'multiplier' => 1.4,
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
                'slug' => 'ember-hound',
                'name' => 'Ember Hound',
                'max_health' => 145,
                'attack' => 28,
                'defense' => 11,
                'experience_reward' => 145,
                'gold_reward' => 55,
                'abilities' => [
                    [
                        'key' => 'burning_bite',
                        'name' => 'Burning Bite',
                        'type' => 'active',
                        'description' => 'Bites its target with burning fangs, leaving a painful wound.',
                        'effect' => 'damage_over_time',
                        'parameters' => [
                            'amount' => 6,
                            'duration' => 2,
                        ],
                        'trigger' => [
                            'type' => 'always',
                        ],
                        'priority' => 15,
                        'chance' => 35,
                        'cooldown' => 3,
                    ],
                ],
            ],
            [
                'slug' => 'cinderfiend',
                'name' => 'Cinderfiend',
                'max_health' => 160,
                'attack' => 30,
                'defense' => 13,
                'experience_reward' => 165,
                'gold_reward' => 65,
                'abilities' => [
                    [
                        'key' => 'cinder_rage',
                        'name' => 'Cinder Rage',
                        'type' => 'active',
                        'description' => 'Unleashes its inner flames to increase its attack when badly wounded.',
                        'effect' => 'buff',
                        'parameters' => [
                            'stat' => 'attack',
                            'amount' => 6,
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
                        'key' => 'burning_core',
                        'name' => 'Burning Core',
                        'type' => 'passive',
                        'description' => 'Its burning core provides increased attack power.',
                        'effect' => 'buff',
                        'parameters' => [
                            'stat' => 'attack',
                            'amount' => 3,
                        ],
                        'trigger' => [
                            'type' => 'always',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'magma-brute',
                'name' => 'Magma Brute',
                'max_health' => 220,
                'attack' => 32,
                'defense' => 18,
                'experience_reward' => 210,
                'gold_reward' => 85,
                'abilities' => [
                    [
                        'key' => 'molten_slam',
                        'name' => 'Molten Slam',
                        'type' => 'active',
                        'description' => 'Slams its target with a devastating molten fist.',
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
                        'key' => 'molten_armor',
                        'name' => 'Molten Armor',
                        'type' => 'passive',
                        'description' => 'Its hardened magma shell provides increased defense.',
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
                'slug' => 'infernal-cultist',
                'name' => 'Infernal Cultist',
                'max_health' => 135,
                'attack' => 35,
                'defense' => 8,
                'experience_reward' => 170,
                'gold_reward' => 70,
                'abilities' => [
                    [
                        'key' => 'hellfire',
                        'name' => 'Hellfire',
                        'type' => 'active',
                        'description' => 'Engulfs its target in infernal flames that continue to burn.',
                        'effect' => 'damage_over_time',
                        'parameters' => [
                            'amount' => 7,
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
                        'key' => 'infernal_curse',
                        'name' => 'Infernal Curse',
                        'type' => 'active',
                        'description' => 'Curses its target, weakening its defenses.',
                        'effect' => 'debuff',
                        'parameters' => [
                            'stat' => 'defense',
                            'amount' => 4,
                            'duration' => 2,
                        ],
                        'trigger' => [
                            'type' => 'always',
                        ],
                        'priority' => 10,
                        'chance' => 25,
                        'cooldown' => 4,
                    ],
                ],
            ],
            [
                'slug' => 'ashen-doomguard',
                'name' => 'Ashen Doomguard',
                'max_health' => 260,
                'attack' => 38,
                'defense' => 22,
                'experience_reward' => 260,
                'gold_reward' => 110,
                'abilities' => [
                    [
                        'key' => 'doom_cleave',
                        'name' => 'Doom Cleave',
                        'type' => 'active',
                        'description' => 'Delivers a powerful cleaving strike with overwhelming force.',
                        'effect' => 'damage',
                        'parameters' => [
                            'multiplier' => 1.9,
                        ],
                        'trigger' => [
                            'type' => 'always',
                        ],
                        'priority' => 20,
                        'chance' => 30,
                        'cooldown' => 3,
                    ],
                    [
                        'key' => 'infernal_fortitude',
                        'name' => 'Infernal Fortitude',
                        'type' => 'passive',
                        'description' => 'Infernal energy reinforces its already formidable defenses.',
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
            [
                'slug' => 'flamewing-drake',
                'name' => 'Flamewing Drake',
                'max_health' => 290,
                'attack' => 42,
                'defense' => 20,
                'experience_reward' => 300,
                'gold_reward' => 130,
                'abilities' => [
                    [
                        'key' => 'flame_breath',
                        'name' => 'Flame Breath',
                        'type' => 'active',
                        'description' => 'Breathes a torrent of fire that continues to burn its target.',
                        'effect' => 'damage_over_time',
                        'parameters' => [
                            'amount' => 8,
                            'duration' => 2,
                        ],
                        'trigger' => [
                            'type' => 'always',
                        ],
                        'priority' => 20,
                        'chance' => 35,
                        'cooldown' => 4,
                    ],
                    [
                        'key' => 'wing_buffet',
                        'name' => 'Wing Buffet',
                        'type' => 'active',
                        'description' => 'Strikes its target with a powerful sweep of its wings.',
                        'effect' => 'damage',
                        'parameters' => [
                            'multiplier' => 1.7,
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
                'slug' => 'elder-inferno-dragon',
                'name' => 'Elder Inferno Dragon',
                'max_health' => 420,
                'attack' => 48,
                'defense' => 28,
                'experience_reward' => 500,
                'gold_reward' => 250,
                'abilities' => [
                    [
                        'key' => 'inferno_breath',
                        'name' => 'Inferno Breath',
                        'type' => 'active',
                        'description' => 'Unleashes devastating inferno flames that burn its target over time.',
                        'effect' => 'damage_over_time',
                        'parameters' => [
                            'amount' => 10,
                            'duration' => 3,
                        ],
                        'trigger' => [
                            'type' => 'always',
                        ],
                        'priority' => 25,
                        'chance' => 40,
                        'cooldown' => 4,
                    ],
                    [
                        'key' => 'dragons_wrath',
                        'name' => "Dragon's Wrath",
                        'type' => 'active',
                        'description' => 'Unleashes devastating dragon fury when its health falls below half.',
                        'effect' => 'damage',
                        'parameters' => [
                            'multiplier' => 2.5,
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
                        'key' => 'molten_regeneration',
                        'name' => 'Molten Regeneration',
                        'type' => 'passive',
                        'description' => 'Its molten blood restores health each turn.',
                        'effect' => 'heal',
                        'parameters' => [
                            'amount' => 10,
                        ],
                        'trigger' => [
                            'type' => 'end_of_turn',
                        ],
                        'cooldown' => 3,
                    ],
                    [
                        'key' => 'infernal_scales',
                        'name' => 'Infernal Scales',
                        'type' => 'passive',
                        'description' => 'Its ancient infernal scales provide immense protection.',
                        'effect' => 'buff',
                        'parameters' => [
                            'stat' => 'defense',
                            'amount' => 8,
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
                    'region_slug' => 'ashen-dominion',
                    'is_active' => true,
                ],
            );
        }
    }
}
