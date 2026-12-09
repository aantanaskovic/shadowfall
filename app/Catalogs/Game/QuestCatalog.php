<?php

namespace App\Catalogs\Game;

class QuestCatalog
{
    /**
     * @return array<int, array{
     *     name:string,
     *     slug:string,
     *     description:string,
     *     difficulty:string,
     *     status:string,
     *     experience_reward:int,
     *     gold_reward:int,
     *     sort_order:int,
     *     objectives:array<int, array{
     *         type:string,
     *         target_slug?:string,
     *         target_key?:string,
     *         required_quantity:int,
     *         sort_order:int
     *     }>
     * }>
     */
    public static function all(): array
    {
        return [
            /*
            |--------------------------------------------------------------------------
            | Progression Quests
            |--------------------------------------------------------------------------
            */

            [
                'name' => 'First Blood',
                'slug' => 'first-blood',
                'description' => 'Claim your first victory and prove that you are ready to face the dangers of Shadowfall.',
                'difficulty' => 'easy',
                'status' => 'active',
                'experience_reward' => 25,
                'gold_reward' => 10,
                'sort_order' => 1,
                'objectives' => [
                    [
                        'type' => 'complete_encounters',
                        'required_quantity' => 1,
                        'sort_order' => 1,
                    ],
                ],
            ],

            [
                'name' => 'First Steps',
                'slug' => 'first-steps',
                'description' => 'Prove your worth by completing your first five encounters.',
                'difficulty' => 'easy',
                'status' => 'active',
                'experience_reward' => 50,
                'gold_reward' => 25,
                'sort_order' => 1,
                'objectives' => [
                    [
                        'type' => 'complete_encounters',
                        'required_quantity' => 5,
                        'sort_order' => 1,
                    ],
                ],
            ],

            [
                'name' => 'A Growing Threat',
                'slug' => 'a-growing-threat',
                'description' => 'Defeat ten enemies and prove that the darkness can be challenged.',
                'difficulty' => 'normal',
                'status' => 'active',
                'experience_reward' => 100,
                'gold_reward' => 50,
                'sort_order' => 2,
                'objectives' => [
                    [
                        'type' => 'defeat_enemies',
                        'required_quantity' => 10,
                        'sort_order' => 1,
                    ],
                ],
            ],

            [
                'name' => 'A Hero Emerges',
                'slug' => 'a-hero-emerges',
                'description' => 'Reach level five and become a stronger force against the darkness.',
                'difficulty' => 'normal',
                'status' => 'active',
                'experience_reward' => 150,
                'gold_reward' => 75,
                'sort_order' => 3,
                'objectives' => [
                    [
                        'type' => 'reach_level',
                        'required_quantity' => 5,
                        'sort_order' => 1,
                    ],
                ],
            ],

            /*
            |--------------------------------------------------------------------------
            | Regional Boss Quests
            |--------------------------------------------------------------------------
            */

            [
                'name' => 'Fall of the Bandit Fortress',
                'slug' => 'fall-of-the-bandit-fortress',
                'description' => 'Defeat the forces guarding the Bandit Fortress and end their reign over the Forsaken Coast.',
                'difficulty' => 'hard',
                'status' => 'active',
                'experience_reward' => 200,
                'gold_reward' => 125,
                'sort_order' => 4,
                'objectives' => [
                    [
                        'type' => 'complete_target',
                        'target_slug' => 'bandit-fortress',
                        'required_quantity' => 1,
                        'sort_order' => 1,
                    ],
                ],
            ],

            [
                'name' => 'The Ancient Dungeon Falls',
                'slug' => 'the-ancient-dungeon-falls',
                'description' => 'Conquer the Ancient Dungeon and put an end to the horrors lurking within the Drowned Marches.',
                'difficulty' => 'hard',
                'status' => 'active',
                'experience_reward' => 250,
                'gold_reward' => 150,
                'sort_order' => 5,
                'objectives' => [
                    [
                        'type' => 'complete_target',
                        'target_slug' => 'ancient-dungeon',
                        'required_quantity' => 1,
                        'sort_order' => 1,
                    ],
                ],
            ],

            [
                'name' => 'Secrets of the Crystal Caverns',
                'slug' => 'secrets-of-the-crystal-caverns',
                'description' => 'Defeat the ancient threat within the Crystal Caverns and reclaim the Hollowwood.',
                'difficulty' => 'hard',
                'status' => 'active',
                'experience_reward' => 300,
                'gold_reward' => 175,
                'sort_order' => 6,
                'objectives' => [
                    [
                        'type' => 'complete_target',
                        'target_slug' => 'crystal-caverns',
                        'required_quantity' => 1,
                        'sort_order' => 1,
                    ],
                ],
            ],

            [
                'name' => 'The Abandoned Mine',
                'slug' => 'the-abandoned-mine',
                'description' => 'Clear the Abandoned Mine and overcome the threat buried beneath the Cursed Highlands.',
                'difficulty' => 'hard',
                'status' => 'active',
                'experience_reward' => 350,
                'gold_reward' => 200,
                'sort_order' => 7,
                'objectives' => [
                    [
                        'type' => 'complete_target',
                        'target_slug' => 'abandoned-mine',
                        'required_quantity' => 1,
                        'sort_order' => 1,
                    ],
                ],
            ],

            /*
            |--------------------------------------------------------------------------
            | Region Discovery Quests
            |--------------------------------------------------------------------------
            */

            [
                'name' => 'Beyond the Coast',
                'slug' => 'beyond-the-coast',
                'description' => 'Secure the Coastal Passage and open the way into the Drowned Marches.',
                'difficulty' => 'normal',
                'status' => 'active',
                'experience_reward' => 100,
                'gold_reward' => 50,
                'sort_order' => 8,
                'objectives' => [
                    [
                        'type' => 'discover_region',
                        'target_key' => 'coastal-passage',
                        'required_quantity' => 1,
                        'sort_order' => 1,
                    ],
                ],
            ],

            [
                'name' => 'The Northern Trail',
                'slug' => 'the-northern-trail',
                'description' => 'Secure the Northern Trail and discover the hidden paths into the Hollowwood.',
                'difficulty' => 'hard',
                'status' => 'active',
                'experience_reward' => 125,
                'gold_reward' => 65,
                'sort_order' => 9,
                'objectives' => [
                    [
                        'type' => 'discover_region',
                        'target_key' => 'northern-trail',
                        'required_quantity' => 1,
                        'sort_order' => 1,
                    ],
                ],
            ],

            [
                'name' => 'Crossing the Sunken Lands',
                'slug' => 'crossing-the-sunken-lands',
                'description' => 'Secure the Sunken Crossing and open a route into the Cursed Highlands.',
                'difficulty' => 'hard',
                'status' => 'active',
                'experience_reward' => 150,
                'gold_reward' => 75,
                'sort_order' => 10,
                'objectives' => [
                    [
                        'type' => 'discover_region',
                        'target_key' => 'sunken-crossing',
                        'required_quantity' => 1,
                        'sort_order' => 1,
                    ],
                ],
            ],

            [
                'name' => 'The Highland Pass',
                'slug' => 'the-highland-pass',
                'description' => 'Secure the Highland Pass and establish a route through the northern mountains.',
                'difficulty' => 'hard',
                'status' => 'active',
                'experience_reward' => 150,
                'gold_reward' => 75,
                'sort_order' => 11,
                'objectives' => [
                    [
                        'type' => 'discover_region',
                        'target_key' => 'highland-pass',
                        'required_quantity' => 1,
                        'sort_order' => 1,
                    ],
                ],
            ],

            [
                'name' => 'The Ashen Gate',
                'slug' => 'the-ashen-gate',
                'description' => 'Defeat the four regional bosses and secure the Ashen Gate to enter the Ashen Dominion.',
                'difficulty' => 'epic',
                'status' => 'active',
                'experience_reward' => 250,
                'gold_reward' => 150,
                'sort_order' => 12,
                'objectives' => [
                    [
                        'type' => 'discover_region',
                        'target_key' => 'ashen-gate',
                        'required_quantity' => 1,
                        'sort_order' => 1,
                    ],
                ],
            ],

            /*
            |--------------------------------------------------------------------------
            | Final Boss Quest
            |--------------------------------------------------------------------------
            */

            [
                'name' => 'The Fall of the Elder Dragon',
                'slug' => 'the-fall-of-the-elder-dragon',
                'description' => 'Defeat the Elder Inferno Dragon in the Dragon\'s Nest and bring an end to its reign of fire.',
                'difficulty' => 'epic',
                'status' => 'active',
                'experience_reward' => 500,
                'gold_reward' => 300,
                'sort_order' => 13,
                'objectives' => [
                    [
                        'type' => 'complete_target',
                        'target_slug' => 'dragons-nest',
                        'required_quantity' => 1,
                        'sort_order' => 1,
                    ],
                ],
            ],

            /*
            |--------------------------------------------------------------------------
            | World Completion Quest
            |--------------------------------------------------------------------------
            */

            [
                'name' => 'A World Reclaimed',
                'slug' => 'a-world-reclaimed',
                'description' => 'Purge the entire world of its threats. Complete every regional target and secure every connection across all five regions.',
                'difficulty' => 'epic',
                'status' => 'active',
                'experience_reward' => 1000,
                'gold_reward' => 750,
                'sort_order' => 14,
                'objectives' => [
                    [
                        'type' => 'complete_all_targets',
                        'required_quantity' => 30,
                        'sort_order' => 1,
                    ],
                ],
            ],
        ];
    }
}
