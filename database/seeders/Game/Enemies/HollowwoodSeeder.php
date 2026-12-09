<?php

namespace Database\Seeders\Game\Enemies;

use App\Models\EnemyTemplate;
use Illuminate\Database\Seeder;

class HollowwoodSeeder extends Seeder
{
    public function run(): void
    {
        $enemies = [
            [
                'slug' => 'thornback-wolf',
                'name' => 'Thornback Wolf',
                'max_health' => 55,
                'attack' => 13,
                'defense' => 4,
                'experience_reward' => 45,
                'gold_reward' => 18,
                'abilities' => [
                    [
                        'key' => 'rending_bite',
                        'name' => 'Rending Bite',
                        'type' => 'active',
                        'description' => 'Tears into its target, causing a wound that deals damage over time.',
                        'effect' => 'damage_over_time',
                        'parameters' => [
                            'amount' => 4,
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
                'slug' => 'ancient-stag',
                'name' => 'Ancient Stag',
                'max_health' => 70,
                'attack' => 14,
                'defense' => 6,
                'experience_reward' => 55,
                'gold_reward' => 22,
                'abilities' => [
                    [
                        'key' => 'ancient_vitality',
                        'name' => 'Ancient Vitality',
                        'type' => 'passive',
                        'description' => 'Draws upon ancient nature magic to restore health each turn.',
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
                'slug' => 'briar-stalker',
                'name' => 'Briar Stalker',
                'max_health' => 65,
                'attack' => 16,
                'defense' => 5,
                'experience_reward' => 60,
                'gold_reward' => 25,
                'abilities' => [
                    [
                        'key' => 'briar_ambush',
                        'name' => 'Briar Ambush',
                        'type' => 'active',
                        'description' => 'Launches a sudden attack from the surrounding briars.',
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
                ],
            ],
            [
                'slug' => 'rootbound-guardian',
                'name' => 'Rootbound Guardian',
                'max_health' => 85,
                'attack' => 15,
                'defense' => 9,
                'experience_reward' => 75,
                'gold_reward' => 30,
                'abilities' => [
                    [
                        'key' => 'entangling_roots',
                        'name' => 'Entangling Roots',
                        'type' => 'active',
                        'description' => 'Binds its target with roots, preventing its next action.',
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
                        'key' => 'bark_armor',
                        'name' => 'Bark Armor',
                        'type' => 'passive',
                        'description' => 'Its thick bark provides increased defense.',
                        'effect' => 'buff',
                        'parameters' => [
                            'stat' => 'defense',
                            'amount' => 4,
                        ],
                        'trigger' => [
                            'type' => 'always',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'hollowwood-dryad',
                'name' => 'Hollowwood Dryad',
                'max_health' => 60,
                'attack' => 18,
                'defense' => 4,
                'experience_reward' => 65,
                'gold_reward' => 28,
                'abilities' => [
                    [
                        'key' => 'withering_curse',
                        'name' => 'Withering Curse',
                        'type' => 'active',
                        'description' => 'Curses its target, weakening its attack.',
                        'effect' => 'debuff',
                        'parameters' => [
                            'stat' => 'attack',
                            'amount' => 3,
                            'duration' => 2,
                        ],
                        'trigger' => [
                            'type' => 'always',
                        ],
                        'priority' => 15,
                        'chance' => 30,
                        'cooldown' => 3,
                    ],
                    [
                        'key' => 'natures_embrace',
                        'name' => "Nature's Embrace",
                        'type' => 'passive',
                        'description' => 'Draws restorative energy from the forest each turn.',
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
                'slug' => 'cursed-treant',
                'name' => 'Cursed Treant',
                'max_health' => 120,
                'attack' => 18,
                'defense' => 12,
                'experience_reward' => 100,
                'gold_reward' => 45,
                'abilities' => [
                    [
                        'key' => 'crushing_branch',
                        'name' => 'Crushing Branch',
                        'type' => 'active',
                        'description' => 'Strikes its target with a massive branch.',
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
                        'key' => 'cursed_roots',
                        'name' => 'Cursed Roots',
                        'type' => 'passive',
                        'description' => 'Its corrupted roots provide increased defense.',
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
                'slug' => 'moonfang-panther',
                'name' => 'Moonfang Panther',
                'max_health' => 65,
                'attack' => 20,
                'defense' => 5,
                'experience_reward' => 75,
                'gold_reward' => 30,
                'abilities' => [
                    [
                        'key' => 'moonlit_pounce',
                        'name' => 'Moonlit Pounce',
                        'type' => 'active',
                        'description' => 'Leaps at its target with devastating force.',
                        'effect' => 'damage',
                        'parameters' => [
                            'multiplier' => 1.8,
                        ],
                        'trigger' => [
                            'type' => 'always',
                        ],
                        'priority' => 20,
                        'chance' => 30,
                        'cooldown' => 3,
                    ],
                    [
                        'key' => 'predators_instinct',
                        'name' => "Predator's Instinct",
                        'type' => 'active',
                        'description' => 'Becomes more aggressive when its health falls below half.',
                        'effect' => 'buff',
                        'parameters' => [
                            'stat' => 'attack',
                            'amount' => 5,
                        ],
                        'trigger' => [
                            'type' => 'health_below',
                            'percentage' => 50,
                        ],
                        'priority' => 10,
                        'chance' => 100,
                        'cooldown' => 4,
                    ],
                ],
            ],
            [
                'slug' => 'elderwood-sentinel',
                'name' => 'Elderwood Sentinel',
                'max_health' => 150,
                'attack' => 21,
                'defense' => 14,
                'experience_reward' => 130,
                'gold_reward' => 60,
                'abilities' => [
                    [
                        'key' => 'worldroot_grasp',
                        'name' => 'Worldroot Grasp',
                        'type' => 'active',
                        'description' => 'Summons ancient roots to bind and stun its target.',
                        'effect' => 'control',
                        'parameters' => [
                            'type' => 'stun',
                            'duration' => 1,
                        ],
                        'trigger' => [
                            'type' => 'always',
                        ],
                        'priority' => 20,
                        'chance' => 30,
                        'cooldown' => 4,
                    ],
                    [
                        'key' => 'ancient_wrath',
                        'name' => 'Ancient Wrath',
                        'type' => 'active',
                        'description' => 'Unleashes devastating ancient power when badly wounded.',
                        'effect' => 'damage',
                        'parameters' => [
                            'multiplier' => 2.0,
                        ],
                        'trigger' => [
                            'type' => 'health_below',
                            'percentage' => 50,
                        ],
                        'priority' => 15,
                        'chance' => 100,
                        'cooldown' => 4,
                    ],
                    [
                        'key' => 'heart_of_the_forest',
                        'name' => 'Heart of the Forest',
                        'type' => 'passive',
                        'description' => 'Restores health through the ancient power of the forest.',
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
        ];

        foreach ($enemies as $enemy) {
            EnemyTemplate::updateOrCreate(
                ['slug' => $enemy['slug']],
                [
                    ...$enemy,
                    'region_slug' => 'hollowwood',
                    'is_active' => true,
                ],
            );
        }
    }
}
