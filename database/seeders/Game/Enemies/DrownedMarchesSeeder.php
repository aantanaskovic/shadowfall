<?php

namespace Database\Seeders\Game\Enemies;

use App\Models\EnemyTemplate;
use Illuminate\Database\Seeder;

class DrownedMarchesSeeder extends Seeder
{
    public function run(): void
    {
        $enemies = [
            [
                'slug' => 'marsh-drifter',
                'name' => 'Marsh Drifter',
                'max_health' => 45,
                'attack' => 8,
                'defense' => 3,
                'experience_reward' => 30,
                'gold_reward' => 12,
                'abilities' => [
                    [
                        'key' => 'rotting_grasp',
                        'name' => 'Rotting Grasp',
                        'type' => 'active',
                        'description' => 'Weakens the target attack with a decaying grasp.',
                        'effect' => 'debuff',
                        'parameters' => [
                            'stat' => 'attack',
                            'amount' => 2,
                            'duration' => 2,
                        ],
                        'trigger' => [
                            'type' => 'always',
                        ],
                        'priority' => 10,
                        'chance' => 25,
                        'cooldown' => 3,
                    ],
                ],
            ],
            [
                'slug' => 'bog-rotter',
                'name' => 'Bog Rotter',
                'max_health' => 60,
                'attack' => 9,
                'defense' => 5,
                'experience_reward' => 40,
                'gold_reward' => 15,
                'abilities' => [
                    [
                        'key' => 'putrid_regeneration',
                        'name' => 'Putrid Regeneration',
                        'type' => 'passive',
                        'description' => 'Restores health through foul swamp regeneration.',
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
                'slug' => 'mire-witch',
                'name' => 'Mire Witch',
                'max_health' => 42,
                'attack' => 13,
                'defense' => 2,
                'experience_reward' => 45,
                'gold_reward' => 20,
                'abilities' => [
                    [
                        'key' => 'miasma',
                        'name' => 'Miasma',
                        'type' => 'active',
                        'description' => 'Releases poisonous mist that damages its target over time.',
                        'effect' => 'damage_over_time',
                        'parameters' => [
                            'amount' => 4,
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
                        'key' => 'weakening_hex',
                        'name' => 'Weakening Hex',
                        'type' => 'active',
                        'description' => 'Curses the target, reducing its defense.',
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
                        'chance' => 25,
                        'cooldown' => 4,
                    ],
                ],
            ],
            [
                'slug' => 'plague-leech',
                'name' => 'Plague Leech',
                'max_health' => 50,
                'attack' => 11,
                'defense' => 2,
                'experience_reward' => 45,
                'gold_reward' => 20,
                'abilities' => [
                    [
                        'key' => 'blood_drain',
                        'name' => 'Blood Drain',
                        'type' => 'active',
                        'description' => 'Drains the target vitality and restores its own health.',
                        'effect' => 'lifesteal',
                        'parameters' => [
                            'percentage' => 40,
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
                'slug' => 'venomfang-crawler',
                'name' => 'Venomfang Crawler',
                'max_health' => 48,
                'attack' => 14,
                'defense' => 3,
                'experience_reward' => 45,
                'gold_reward' => 18,
                'abilities' => [
                    [
                        'key' => 'venomous_fangs',
                        'name' => 'Venomous Fangs',
                        'type' => 'active',
                        'description' => 'Poisons its target with venom that deals damage over time.',
                        'effect' => 'damage_over_time',
                        'parameters' => [
                            'amount' => 5,
                            'duration' => 3,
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
                'slug' => 'swamp-stalker',
                'name' => 'Swamp Stalker',
                'max_health' => 55,
                'attack' => 12,
                'defense' => 4,
                'experience_reward' => 45,
                'gold_reward' => 18,
                'abilities' => [
                    [
                        'key' => 'predators_lunge',
                        'name' => "Predator's Lunge",
                        'type' => 'active',
                        'description' => 'Launches a sudden attack with increased damage.',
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
                        'key' => 'camouflaged_hunter',
                        'name' => 'Camouflaged Hunter',
                        'type' => 'passive',
                        'description' => 'Uses swamp camouflage to maintain increased defense.',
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
                'slug' => 'mire-abomination',
                'name' => 'Mire Abomination',
                'max_health' => 90,
                'attack' => 15,
                'defense' => 7,
                'experience_reward' => 70,
                'gold_reward' => 30,
                'abilities' => [
                    [
                        'key' => 'bog_slam',
                        'name' => 'Bog Slam',
                        'type' => 'active',
                        'description' => 'Slams its target with overwhelming force.',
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
                        'key' => 'rotting_core',
                        'name' => 'Rotting Core',
                        'type' => 'passive',
                        'description' => 'Regenerates health through its corrupted core.',
                        'effect' => 'heal',
                        'parameters' => [
                            'amount' => 7,
                        ],
                        'trigger' => [
                            'type' => 'end_of_turn',
                        ],
                        'cooldown' => 3,
                    ],
                ],
            ],
            [
                'slug' => 'drowned-warden',
                'name' => 'Drowned Warden',
                'max_health' => 110,
                'attack' => 17,
                'defense' => 8,
                'experience_reward' => 90,
                'gold_reward' => 40,
                'abilities' => [
                    [
                        'key' => 'drowning_grasp',
                        'name' => 'Drowning Grasp',
                        'type' => 'active',
                        'description' => 'Seizes its target with a crushing grip, stunning it.',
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
                        'key' => 'wardens_curse',
                        'name' => "Warden's Curse",
                        'type' => 'active',
                        'description' => 'Places a curse that weakens the target attack.',
                        'effect' => 'debuff',
                        'parameters' => [
                            'stat' => 'attack',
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
                    [
                        'key' => 'undead_resilience',
                        'name' => 'Undead Resilience',
                        'type' => 'passive',
                        'description' => 'Its undead body provides increased defense.',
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
        ];

        foreach ($enemies as $enemy) {
            EnemyTemplate::updateOrCreate(
                ['slug' => $enemy['slug']],
                [
                    ...$enemy,
                    'region_slug' => 'drowned-marches',
                    'is_active' => true,
                ],
            );
        }
    }
}
