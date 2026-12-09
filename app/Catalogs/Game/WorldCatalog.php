<?php

namespace App\Catalogs\Game;

class WorldCatalog
{
    /**
     * @return array<int, array{
     *     name: string,
     *     slug: string,
     *     description: string,
     *     x: int,
     *     y: int,
     *     sort_order: int
     * }>
     */
    public static function regions(): array
    {
        return [
            [
                'name' => 'The Forsaken Coast',
                'slug' => 'forsaken-coast',
                'description' => 'A rugged coastline of rocky cliffs, forgotten fishing settlements, shipwrecks and hidden coves.',
                'x' => 15,
                'y' => 70,
                'sort_order' => 0,
            ],
            [
                'name' => 'The Drowned Marches',
                'slug' => 'drowned-marches',
                'description' => 'A vast expanse of flooded lowlands, drowned settlements, dark swamps and winding waterways.',
                'x' => 38,
                'y' => 82,
                'sort_order' => 1,
            ],
            [
                'name' => 'The Hollowwood',
                'slug' => 'hollowwood',
                'description' => 'An ancient forest of enormous trees, forgotten shrines and ruins swallowed by twisted roots.',
                'x' => 25,
                'y' => 25,
                'sort_order' => 2,
            ],
            [
                'name' => 'The Cursed Highlands',
                'slug' => 'cursed-highlands',
                'description' => 'A harsh mountain region of frozen valleys, jagged peaks, ruined fortresses and ancient dangers.',
                'x' => 65,
                'y' => 35,
                'sort_order' => 3,
            ],
            [
                'name' => 'The Ashen Dominion',
                'slug' => 'ashen-dominion',
                'description' => 'A volcanic domain of blackened mountains, ash-covered valleys, ancient caves and dragon-haunted lands.',
                'x' => 85,
                'y' => 75,
                'sort_order' => 4,
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        $regionTargets = [
            'ruined-coast' => 'forsaken-coast',
            'shipwreck-cove' => 'forsaken-coast',
            'smugglers-hideout' => 'forsaken-coast',
            'blackwater-village' => 'forsaken-coast',
            'bandit-fortress' => 'forsaken-coast',

            'sunken-marsh' => 'drowned-marches',
            'flooded-village' => 'drowned-marches',
            'mire-of-whispers' => 'drowned-marches',
            'drowned-cemetery' => 'drowned-marches',
            'ancient-dungeon' => 'drowned-marches',

            'forgotten-forest' => 'hollowwood',
            'spiders-hollow' => 'hollowwood',
            'blighted-grove' => 'hollowwood',
            'ancient-ruins' => 'hollowwood',
            'crystal-caverns' => 'hollowwood',

            'frostpeak-pass' => 'cursed-highlands',
            'frozen-lake' => 'cursed-highlands',
            'forsaken-outpost' => 'cursed-highlands',
            'blackstone-quarry' => 'cursed-highlands',
            'abandoned-mine' => 'cursed-highlands',

            'ashen-quarry' => 'ashen-dominion',
            'ember-fields' => 'ashen-dominion',
            'obsidian-ruins' => 'ashen-dominion',
            'burning-citadel' => 'ashen-dominion',
            'dragons-nest' => 'ashen-dominion',
        ];

        $mainTargets = [
            'bandit-fortress' => [
                'ruined-coast',
                'shipwreck-cove',
                'smugglers-hideout',
                'blackwater-village',
            ],
            'ancient-dungeon' => [
                'sunken-marsh',
                'flooded-village',
                'mire-of-whispers',
                'drowned-cemetery',
            ],
            'crystal-caverns' => [
                'forgotten-forest',
                'spiders-hollow',
                'blighted-grove',
                'ancient-ruins',
            ],
            'abandoned-mine' => [
                'frostpeak-pass',
                'frozen-lake',
                'forsaken-outpost',
                'blackstone-quarry',
            ],
            'dragons-nest' => [
                'ashen-quarry',
                'ember-fields',
                'obsidian-ruins',
                'burning-citadel',
            ],
        ];

        $regionPositions = [
            'forsaken-coast' => [
                [15, 20],
                [80, 20],
                [50, 48],
                [15, 78],
                [80, 78],
            ],
            'drowned-marches' => [
                [15, 20],
                [80, 20],
                [50, 48],
                [15, 78],
                [80, 78],
            ],
            'hollowwood' => [
                [15, 20],
                [80, 20],
                [50, 48],
                [15, 78],
                [80, 78],
            ],
            'cursed-highlands' => [
                [15, 20],
                [80, 20],
                [50, 48],
                [15, 78],
                [80, 78],
            ],
            'ashen-dominion' => [
                [15, 20],
                [80, 20],
                [50, 48],
                [15, 78],
                [80, 78],
            ],
        ];

        $encounterPositions = [
            [20, 25],
            [75, 25],
            [25, 75],
            [75, 75],
        ];

        $sortOrder = array_flip(array_keys($regionTargets));
        $regionPositionIndexes = [];

        $targets = array_filter(
            self::catalog(),
            fn(array $target) => isset($regionTargets[$target['slug']])
        );

        foreach ($targets as &$target) {
            $slug = $target['slug'];
            $regionSlug = $regionTargets[$slug];

            $target['region_slug'] = $regionSlug;
            $target['is_main'] = isset($mainTargets[$slug]);
            $target['sort_order'] = $sortOrder[$slug];

            $target['requirements'] = array_map(
                fn(string $requiredSlug) => [
                    'type' => 'target_completed',
                    'required_target_slug' => $requiredSlug,
                    'quantity' => 1,
                ],
                $mainTargets[$slug] ?? [],
            );

            $positionIndex = $regionPositionIndexes[$regionSlug] ?? 0;

            [$target['x'], $target['y']] = $regionPositions[$regionSlug][$positionIndex];

            $regionPositionIndexes[$regionSlug] = $positionIndex + 1;

            $encounterIndex = 0;

            foreach ($target['stages'] as &$stage) {
                $encounterLimit = $stage['sort_order'] === 0 ? 2 : 1;

                $stage['encounters'] = array_values(
                    array_slice($stage['encounters'], 0, $encounterLimit)
                );

                foreach ($stage['encounters'] as &$encounter) {
                    [$encounter['x'], $encounter['y']] = $encounterPositions[$encounterIndex];

                    $encounterIndex++;
                }

                unset($encounter);
            }

            unset($stage);
        }

        unset($target);

        usort(
            $targets,
            fn(array $a, array $b) => $a['sort_order'] <=> $b['sort_order']
        );

        return array_values($targets);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function connections(): array
    {
        return [
            [
                'name' => 'Coastal Passage',
                'slug' => 'coastal-passage',
                'description' => 'A dangerous coastal route connecting the rocky shores of the Forsaken Coast with the flooded lowlands of the Drowned Marches.',
                'type' => 'connection',
                'difficulty' => 'normal',
                'region_positions' => [
                    'forsaken-coast' => [
                        'x' => 95,
                        'y' => 45,
                    ],
                    'drowned-marches' => [
                        'x' => 5,
                        'y' => 45,
                    ],
                ],
                'sort_order' => 0,
                'experience_reward' => 200,
                'gold_reward' => 100,
                'from_region_slug' => 'forsaken-coast',
                'to_region_slug' => 'drowned-marches',
                'requirements' => [],
                'stages' => [
                    [
                        'name' => 'The Broken Shore',
                        'description' => 'A narrow coastal path passes through the remains of an abandoned settlement.',
                        'sort_order' => 0,
                        'encounters' => [
                            [
                                'name' => 'Coastal Raiders',
                                'description' => 'Hostile creatures have occupied the abandoned coastal path.',
                                'x' => 30,
                                'y' => 40,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'coastal-bandit', 'quantity' => 2],
                                    ['key' => 'marsh-drifter', 'quantity' => 1],
                                ],
                            ],
                            [
                                'name' => 'The Forgotten Watch',
                                'description' => 'Undead guardians defend the passage leading into the marshlands.',
                                'x' => 75,
                                'y' => 65,
                                'sort_order' => 1,
                                'enemies' => [
                                    ['key' => 'drowned-corsair', 'quantity' => 1],
                                    ['key' => 'bog-rotter', 'quantity' => 1],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Northern Trail',
                'slug' => 'northern-trail',
                'description' => 'An overgrown trail leading from the Forsaken Coast into the ancient depths of the Hollowwood.',
                'type' => 'connection',
                'difficulty' => 'hard',
                'region_positions' => [
                    'forsaken-coast' => [
                        'x' => 60,
                        'y' => 12,
                    ],
                    'hollowwood' => [
                        'x' => 40,
                        'y' => 89,
                    ],
                ],
                'sort_order' => 1,
                'experience_reward' => 250,
                'gold_reward' => 125,
                'from_region_slug' => 'forsaken-coast',
                'to_region_slug' => 'hollowwood',
                'requirements' => [],
                'stages' => [
                    [
                        'name' => 'The Overgrown Trail',
                        'description' => 'Ancient trees and thick vegetation conceal the dangers of the northern route.',
                        'sort_order' => 0,
                        'encounters' => [
                            [
                                'name' => 'Forest Stalkers',
                                'description' => 'Hostile creatures lurk among the roots and fallen trees.',
                                'x' => 35,
                                'y' => 30,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'shore-stalker', 'quantity' => 2],
                                    ['key' => 'thornback-wolf', 'quantity' => 1],
                                ],
                            ],
                            [
                                'name' => 'The Ancient Guardians',
                                'description' => 'Ancient undead stand watch over the entrance to the Hollowwood.',
                                'x' => 70,
                                'y' => 70,
                                'sort_order' => 1,
                                'enemies' => [
                                    ['key' => 'moonfang-panther', 'quantity' => 1],
                                    ['key' => 'briar-stalker', 'quantity' => 1],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Sunken Crossing',
                'slug' => 'sunken-crossing',
                'description' => 'A treacherous route through flooded ruins and submerged passages connecting the Drowned Marches with the Cursed Highlands.',
                'type' => 'connection',
                'difficulty' => 'hard',
                'region_positions' => [
                    'drowned-marches' => [
                        'x' => 40,
                        'y' => 12,
                    ],
                    'cursed-highlands' => [
                        'x' => 60,
                        'y' => 89,
                    ],
                ],
                'sort_order' => 2,
                'experience_reward' => 300,
                'gold_reward' => 150,
                'from_region_slug' => 'drowned-marches',
                'to_region_slug' => 'cursed-highlands',
                'requirements' => [],
                'stages' => [
                    [
                        'name' => 'The Flooded Ruins',
                        'description' => 'Broken stone structures emerge from the dark waters along the northern route.',
                        'sort_order' => 0,
                        'encounters' => [
                            [
                                'name' => 'The Drowned Dead',
                                'description' => 'Undead creatures wander through the flooded ruins.',
                                'x' => 30,
                                'y' => 55,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'drowned-warden', 'quantity' => 2],
                                    ['key' => 'frostfang-wolf', 'quantity' => 1],
                                ],
                            ],
                            [
                                'name' => 'The Ruin Keeper',
                                'description' => 'A powerful creature guards the last passage leading towards the highlands.',
                                'x' => 75,
                                'y' => 35,
                                'sort_order' => 1,
                                'enemies' => [
                                    ['key' => 'glacier-troll', 'quantity' => 1],
                                    ['key' => 'frozen-revenant', 'quantity' => 1],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Highland Pass',
                'slug' => 'highland-pass',
                'description' => 'A narrow mountain passage connecting the ancient forests of the Hollowwood with the frozen Cursed Highlands.',
                'type' => 'connection',
                'difficulty' => 'hard',
                'region_positions' => [
                    'hollowwood' => [
                        'x' => 70,
                        'y' => 12,
                    ],
                    'cursed-highlands' => [
                        'x' => 30,
                        'y' => 89,
                    ],
                ],
                'sort_order' => 3,
                'experience_reward' => 350,
                'gold_reward' => 175,
                'from_region_slug' => 'hollowwood',
                'to_region_slug' => 'cursed-highlands',
                'requirements' => [],
                'stages' => [
                    [
                        'name' => 'The Mountain Approach',
                        'description' => 'A steep trail winds through rocky cliffs and exposed mountain paths.',
                        'sort_order' => 0,
                        'encounters' => [
                            [
                                'name' => 'The Mountain Raiders',
                                'description' => 'Hostile creatures have established a camp along the mountain trail.',
                                'x' => 35,
                                'y' => 65,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'cursed-treant', 'quantity' => 2],
                                    ['key' => 'frostbound-knight', 'quantity' => 1],
                                ],
                            ],
                            [
                                'name' => 'The Frozen Sentinels',
                                'description' => 'Undead warriors guard the final ascent into the Cursed Highlands.',
                                'x' => 75,
                                'y' => 30,
                                'sort_order' => 1,
                                'enemies' => [
                                    ['key' => 'elderwood-sentinel', 'quantity' => 1],
                                    ['key' => 'wyrm-of-the-peaks', 'quantity' => 1],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Ashen Gate',
                'slug' => 'ashen-gate',
                'description' => 'An ancient fortified passage connecting the Cursed Highlands with the volcanic heart of the Ashen Dominion.',
                'type' => 'connection',
                'difficulty' => 'hard',
                'region_positions' => [
                    'cursed-highlands' => [
                        'x' => 95,
                        'y' => 55,
                    ],
                    'ashen-dominion' => [
                        'x' => 5,
                        'y' => 45,
                    ],
                ],
                'sort_order' => 4,
                'experience_reward' => 500,
                'gold_reward' => 250,
                'from_region_slug' => 'cursed-highlands',
                'to_region_slug' => 'ashen-dominion',
                'requirements' => [
                    [
                        'type' => 'target_completed',
                        'required_target_slug' => 'bandit-fortress',
                        'quantity' => 1,
                    ],
                    [
                        'type' => 'target_completed',
                        'required_target_slug' => 'ancient-dungeon',
                        'quantity' => 1,
                    ],
                    [
                        'type' => 'target_completed',
                        'required_target_slug' => 'crystal-caverns',
                        'quantity' => 1,
                    ],
                    [
                        'type' => 'target_completed',
                        'required_target_slug' => 'abandoned-mine',
                        'quantity' => 1,
                    ],
                ],
                'stages' => [
                    [
                        'name' => 'The Ashen Gate',
                        'description' => 'An ancient fortress guards the only known passage into the dragon lands.',
                        'sort_order' => 0,
                        'encounters' => [
                            [
                                'name' => 'The Gate Guardians',
                                'description' => 'Ancient guardians protect the outer defenses of the gate.',
                                'x' => 30,
                                'y' => 45,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'wyrm-of-the-peaks', 'quantity' => 2],
                                    ['key' => 'ashen-doomguard', 'quantity' => 1],
                                ],
                            ],
                            [
                                'name' => 'The Last Defenders',
                                'description' => 'The final guardians stand between the highlands and the Ashen Dominion.',
                                'x' => 75,
                                'y' => 55,
                                'sort_order' => 1,
                                'enemies' => [
                                    ['key' => 'flamewing-drake', 'quantity' => 1],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function additionalTargets(): array
    {
        return [
            self::makeRegionalTarget(
                'Shipwreck Cove',
                'shipwreck-cove',
                'A secluded cove filled with wrecked ships and dangerous scavengers.',
                'coast',
                'easy',
                110,
                55,
                ['The Wreckage', 'The Hidden Cove', 'The Smuggler\'s Cache'],
                ['Wreck Scavengers', 'Cove Raiders', 'Hidden Guardians'],
                [
                    [
                        ['key' => 'drowned-corsair', 'quantity' => 2],
                    ],
                    [
                        ['key' => 'shore-stalker', 'quantity' => 1],
                        ['key' => 'drowned-sailor', 'quantity' => 1],
                    ],
                    [
                        ['key' => 'drowned-sailor', 'quantity' => 2],
                    ],
                    [
                        ['key' => 'reef-serpent', 'quantity' => 1],
                    ],
                ],
            ),
            self::makeRegionalTarget(
                'Smuggler\'s Hideout',
                'smugglers-hideout',
                'A concealed hideout where ruthless smugglers store their stolen goods.',
                'coast',
                'normal',
                150,
                70,
                ['The Coastal Path', 'The Hidden Camp', 'The Smuggler Den'],
                ['Lookout Patrol', 'Camp Defenders', 'Den Guardians'],
                [
                    [
                        ['key' => 'bandit-archer', 'quantity' => 2],
                    ],
                    [
                        ['key' => 'coastal-bandit', 'quantity' => 1],
                        ['key' => 'bandit-raider', 'quantity' => 1],
                    ],
                    [
                        ['key' => 'bandit-raider', 'quantity' => 2],
                    ],
                    [
                        ['key' => 'saltwater-horror', 'quantity' => 1],
                        ['key' => 'shore-stalker', 'quantity' => 1],
                    ],
                ],
            ),
            self::makeRegionalTarget(
                'Blackwater Village',
                'blackwater-village',
                'A ruined fishing village swallowed by dark coastal waters.',
                'coast',
                'normal',
                160,
                80,
                ['The Drowned Streets', 'The Old Harbor', 'The Village Square'],
                ['Drowned Scavengers', 'Harbor Watch', 'Village Defenders'],
                [
                    [
                        ['key' => 'drowned-sailor', 'quantity' => 2],
                    ],
                    [
                        ['key' => 'drowned-corsair', 'quantity' => 1],
                        ['key' => 'shore-stalker', 'quantity' => 1],
                    ],
                    [
                        ['key' => 'reef-serpent', 'quantity' => 1],
                        ['key' => 'saltwater-horror', 'quantity' => 1],
                    ],
                    [
                        ['key' => 'reef-serpent', 'quantity' => 2],
                    ],
                ],
            ),

            self::makeRegionalTarget(
                'Flooded Village',
                'flooded-village',
                'A half-submerged settlement haunted by creatures from the marsh.',
                'marsh',
                'normal',
                170,
                80,
                ['The Sunken Homes', 'The Flooded Square', 'The Bell Tower'],
                ['Marsh Wanderers', 'Flooded Defenders', 'Bell Tower Guardians'],
                [
                    [
                        ['key' => 'bog-rotter', 'quantity' => 2],
                    ],
                    [
                        ['key' => 'marsh-drifter', 'quantity' => 1],
                        ['key' => 'plague-leech', 'quantity' => 1],
                    ],
                    [
                        ['key' => 'swamp-stalker', 'quantity' => 2],
                    ],
                    [
                        ['key' => 'venomfang-crawler', 'quantity' => 1],
                    ],
                ],
            ),
            self::makeRegionalTarget(
                'Mire of Whispers',
                'mire-of-whispers',
                'A cursed stretch of marshland where strange sounds lure travelers into danger.',
                'marsh',
                'normal',
                185,
                90,
                ['The Whispering Reeds', 'The Black Pools', 'The Sunken Shrine'],
                ['Mire Stalkers', 'Pool Guardians', 'Shrine Keepers'],
                [
                    [
                        ['key' => 'plague-leech', 'quantity' => 2],
                    ],
                    [
                        ['key' => 'mire-witch', 'quantity' => 1],
                        ['key' => 'marsh-drifter', 'quantity' => 1],
                    ],
                    [
                        ['key' => 'venomfang-crawler', 'quantity' => 2],
                    ],
                    [
                        ['key' => 'mire-abomination', 'quantity' => 1],
                    ],
                ],
            ),
            self::makeRegionalTarget(
                'Drowned Cemetery',
                'drowned-cemetery',
                'An ancient burial ground submerged beneath the dark waters.',
                'marsh',
                'hard',
                210,
                105,
                ['The Graveyard Shore', 'The Sunken Graves', 'The Forgotten Crypt'],
                ['Grave Robbers', 'Restless Dead', 'Crypt Guardians'],
                [
                    [
                        ['key' => 'bog-rotter', 'quantity' => 2],
                    ],
                    [
                        ['key' => 'swamp-stalker', 'quantity' => 1],
                        ['key' => 'venomfang-crawler', 'quantity' => 1],
                    ],
                    [
                        ['key' => 'mire-abomination', 'quantity' => 2],
                    ],
                    [
                        ['key' => 'drowned-warden', 'quantity' => 1],
                    ],
                ],
            ),

            self::makeRegionalTarget(
                'Spider\'s Hollow',
                'spiders-hollow',
                'A shadowed forest hollow filled with webs and lurking predators.',
                'forest',
                'normal',
                170,
                85,
                ['The Webbed Trail', 'The Spider Nest', 'The Hollow Heart'],
                ['Web Crawlers', 'Nest Guardians', 'Hollow Stalkers'],
                [
                    [
                        ['key' => 'briar-stalker', 'quantity' => 2],
                    ],
                    [
                        ['key' => 'moonfang-panther', 'quantity' => 1],
                        ['key' => 'thornback-wolf', 'quantity' => 1],
                    ],
                    [
                        ['key' => 'moonfang-panther', 'quantity' => 2],
                    ],
                    [
                        ['key' => 'rootbound-guardian', 'quantity' => 1],
                    ],
                ],
            ),
            self::makeRegionalTarget(
                'Blighted Grove',
                'blighted-grove',
                'A corrupted grove where twisted roots and hostile creatures spread a dark blight.',
                'forest',
                'normal',
                185,
                90,
                ['The Withered Trees', 'The Blighted Roots', 'The Corrupted Clearing'],
                ['Grove Scavengers', 'Root Defenders', 'Blight Guardians'],
                [
                    [
                        ['key' => 'ancient-stag', 'quantity' => 2],
                    ],
                    [
                        ['key' => 'hollowwood-dryad', 'quantity' => 1],
                        ['key' => 'briar-stalker', 'quantity' => 1],
                    ],
                    [
                        ['key' => 'cursed-treant', 'quantity' => 2],
                    ],
                    [
                        ['key' => 'elderwood-sentinel', 'quantity' => 1],
                    ],
                ],
            ),
            self::makeRegionalTarget(
                'Ancient Ruins',
                'ancient-ruins',
                'Forgotten stone ruins hidden beneath the ancient trees of the Hollowwood.',
                'dungeon',
                'hard',
                220,
                110,
                ['The Broken Entrance', 'The Forgotten Halls', 'The Ancient Sanctum'],
                ['Ruin Scavengers', 'Hall Guardians', 'Sanctum Defenders'],
                [
                    [
                        ['key' => 'rootbound-guardian', 'quantity' => 2],
                    ],
                    [
                        ['key' => 'cursed-treant', 'quantity' => 1],
                        ['key' => 'hollowwood-dryad', 'quantity' => 1],
                    ],
                    [
                        ['key' => 'cursed-treant', 'quantity' => 2],
                    ],
                    [
                        ['key' => 'elderwood-sentinel', 'quantity' => 1],
                    ],
                ],
            ),

            self::makeRegionalTarget(
                'Frozen Lake',
                'frozen-lake',
                'A vast frozen lake surrounded by cliffs and dangerous icebound creatures.',
                'mountain',
                'normal',
                185,
                90,
                ['The Icy Shore', 'The Frozen Crossing', 'The Deep Ice'],
                ['Shore Raiders', 'Icebound Watchers', 'Frozen Guardians'],
                [
                    [
                        ['key' => 'frozen-revenant', 'quantity' => 2],
                    ],
                    [
                        ['key' => 'rimewing-harpy', 'quantity' => 1],
                        ['key' => 'frostfang-wolf', 'quantity' => 1],
                    ],
                    [
                        ['key' => 'iceclaw-bear', 'quantity' => 2],
                    ],
                    [
                        ['key' => 'frostbound-knight', 'quantity' => 1],
                    ],
                ],
            ),
            self::makeRegionalTarget(
                'Forsaken Outpost',
                'forsaken-outpost',
                'An abandoned mountain outpost now occupied by hostile forces.',
                'dungeon',
                'normal',
                200,
                100,
                ['The Outer Barracks', 'The Watchtower', 'The Command Post'],
                ['Outpost Patrol', 'Tower Defenders', 'Command Guards'],
                [
                    [
                        ['key' => 'cursed-highlander', 'quantity' => 2],
                    ],
                    [
                        ['key' => 'frostbound-knight', 'quantity' => 1],
                        ['key' => 'frozen-revenant', 'quantity' => 1],
                    ],
                    [
                        ['key' => 'rimewing-harpy', 'quantity' => 2],
                    ],
                    [
                        ['key' => 'glacier-troll', 'quantity' => 1],
                    ],
                ],
            ),
            self::makeRegionalTarget(
                'Blackstone Quarry',
                'blackstone-quarry',
                'A vast quarry carved into dark stone beneath the frozen highlands.',
                'mine',
                'hard',
                225,
                115,
                ['The Quarry Rim', 'The Deep Excavation', 'The Blackstone Pit'],
                ['Quarry Scavengers', 'Excavation Guardians', 'Pit Defenders'],
                [
                    [
                        ['key' => 'iceclaw-bear', 'quantity' => 2],
                    ],
                    [
                        ['key' => 'frostbound-knight', 'quantity' => 1],
                        ['key' => 'frozen-revenant', 'quantity' => 1],
                    ],
                    [
                        ['key' => 'glacier-troll', 'quantity' => 2],
                    ],
                    [
                        ['key' => 'wyrm-of-the-peaks', 'quantity' => 1],
                    ],
                ],
            ),

            self::makeRegionalTarget(
                'Ember Fields',
                'ember-fields',
                'A scorched volcanic plain where rivers of molten rock cut through the ash.',
                'mine',
                'normal',
                210,
                105,
                ['The Ashen Flats', 'The Molten Ravine', 'The Ember Fields'],
                ['Ash Wanderers', 'Ravine Guardians', 'Ember Defenders'],
                [
                    [
                        ['key' => 'ember-hound', 'quantity' => 2],
                    ],
                    [
                        ['key' => 'infernal-cultist', 'quantity' => 1],
                        ['key' => 'ashen-imp', 'quantity' => 1],
                    ],
                    [
                        ['key' => 'magma-brute', 'quantity' => 2],
                    ],
                    [
                        ['key' => 'cinderfiend', 'quantity' => 1],
                        ['key' => 'infernal-cultist', 'quantity' => 1],
                    ],
                ],
            ),
            self::makeRegionalTarget(
                'Obsidian Ruins',
                'obsidian-ruins',
                'The remains of an ancient city built from black volcanic glass.',
                'dungeon',
                'hard',
                240,
                120,
                ['The Shattered Gates', 'The Obsidian Halls', 'The Black Sanctuary'],
                ['Ruins Scavengers', 'Obsidian Guardians', 'Sanctuary Defenders'],
                [
                    [
                        ['key' => 'cinderfiend', 'quantity' => 2],
                    ],
                    [
                        ['key' => 'magma-brute', 'quantity' => 1],
                        ['key' => 'infernal-cultist', 'quantity' => 1],
                    ],
                    [
                        ['key' => 'ashen-doomguard', 'quantity' => 2],
                    ],
                    [
                        ['key' => 'flamewing-drake', 'quantity' => 1],
                    ],
                ],
            ),
            self::makeRegionalTarget(
                'The Burning Citadel',
                'burning-citadel',
                'A fortified stronghold surrounded by fire and guarded by the Dominion\'s fiercest warriors.',
                'dungeon',
                'hard',
                275,
                140,
                ['The Outer Ramparts', 'The Burning Courtyard', 'The Throne Hall'],
                ['Citadel Patrol', 'Courtyard Defenders', 'Throne Guardians'],
                [
                    [
                        ['key' => 'infernal-cultist', 'quantity' => 2],
                    ],
                    [
                        ['key' => 'ashen-doomguard', 'quantity' => 1],
                        ['key' => 'cinderfiend', 'quantity' => 1],
                    ],
                    [
                        ['key' => 'flamewing-drake', 'quantity' => 2],
                    ],
                    [
                        ['key' => 'ashen-doomguard', 'quantity' => 1],
                        ['key' => 'magma-brute', 'quantity' => 1],
                    ],
                ],
            ),
        ];
    }

    /**
     * @param array<int, string> $stageNames
     * @param array<int, string> $encounterNames
     * @param array<int, array<int, array{key: string, quantity: int}>> $enemyGroups
     *
     * @return array<string, mixed>
     */
    private static function makeRegionalTarget(
        string $name,
        string $slug,
        string $description,
        string $type,
        string $difficulty,
        int $experienceReward,
        int $goldReward,
        array $stageNames,
        array $encounterNames,
        array $enemyGroups,
    ): array {
        $stageDescriptions = [
            "The first part of the expedition through {$name}.",
            'The deeper areas hold more dangerous threats.',
            'The final area contains the strongest defenders.',
        ];

        $encounters = [];

        foreach ($enemyGroups as $index => $enemyGroup) {
            $stageIndex = match ($index) {
                0, 1 => 0,
                2 => 1,
                default => 2,
            };

            $encounterName = $encounterNames[$index]
                ?? "{$stageNames[$stageIndex]} Guardians";

            $encounters[$stageIndex][] = [
                'name' => $encounterName,
                'description' => "Hostile creatures defend {$encounterName}.",
                'x' => 0,
                'y' => 0,
                'sort_order' => count($encounters[$stageIndex] ?? []),
                'enemies' => $enemyGroup,
            ];
        }

        $stages = [];

        foreach ($stageNames as $index => $stageName) {
            $stages[] = [
                'name' => $stageName,
                'description' => $stageDescriptions[$index],
                'sort_order' => $index,
                'encounters' => $encounters[$index] ?? [],
            ];
        }

        return [
            'name' => $name,
            'slug' => $slug,
            'description' => $description,
            'type' => $type,
            'difficulty' => $difficulty,
            'x' => 0,
            'y' => 0,
            'sort_order' => 0,
            'experience_reward' => $experienceReward,
            'gold_reward' => $goldReward,
            'requirements' => [],
            'stages' => $stages,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function catalog(): array
    {
        $targets = [
            [
                'name' => 'Forgotten Forest',
                'slug' => 'forgotten-forest',
                'description' => 'A once peaceful forest now overrun by hostile creatures.',
                'type' => 'forest',
                'difficulty' => 'easy',
                'x' => 20,
                'y' => 50,
                'sort_order' => 0,
                'experience_reward' => 100,
                'gold_reward' => 50,
                'requirements' => [],
                'stages' => [
                    [
                        'name' => 'Forest Entrance',
                        'description' => 'The first signs of danger appear among the trees.',
                        'sort_order' => 0,
                        'encounters' => [
                            [
                                'name' => 'Forest Patrol',
                                'description' => 'A group of goblins guards the forest entrance.',
                                'x' => 25,
                                'y' => 35,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'thornback-wolf', 'quantity' => 2],
                                ],
                            ],
                            [
                                'name' => 'Forest Ambush',
                                'description' => 'More dangerous creatures emerge from the forest.',
                                'x' => 55,
                                'y' => 60,
                                'sort_order' => 1,
                                'enemies' => [
                                    ['key' => 'ancient-stag', 'quantity' => 1],
                                    ['key' => 'thornback-wolf', 'quantity' => 1],
                                ],
                            ],
                        ],
                    ],
                    [
                        'name' => 'Deep Woods',
                        'description' => 'The deeper parts of the forest hide stronger threats.',
                        'sort_order' => 1,
                        'encounters' => [
                            [
                                'name' => 'Hidden Camp',
                                'description' => 'A goblin camp is protected by a powerful brute.',
                                'x' => 30,
                                'y' => 35,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'briar-stalker', 'quantity' => 2],
                                ],
                            ],
                        ],
                    ],
                    [
                        'name' => 'Ancient Grove',
                        'description' => 'An ancient clearing hides the source of the forest corruption.',
                        'sort_order' => 2,
                        'encounters' => [
                            [
                                'name' => 'Corrupted Guardians',
                                'description' => 'Powerful creatures guard the ancient grove.',
                                'x' => 35,
                                'y' => 75,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'hollowwood-dryad', 'quantity' => 1],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Abandoned Mine',
                'slug' => 'abandoned-mine',
                'description' => 'An abandoned mine filled with creatures lurking in its tunnels.',
                'type' => 'mine',
                'difficulty' => 'normal',
                'x' => 43,
                'y' => 45,
                'sort_order' => 1,
                'experience_reward' => 175,
                'gold_reward' => 85,
                'requirements' => [],
                'stages' => [
                    [
                        'name' => 'Mine Entrance',
                        'description' => 'The entrance is guarded by goblins and skeletons.',
                        'sort_order' => 0,
                        'encounters' => [
                            [
                                'name' => 'Mine Guards',
                                'description' => 'Several creatures stand between you and the mine.',
                                'x' => 20,
                                'y' => 30,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'frostfang-wolf', 'quantity' => 2],
                                ],
                            ],
                            [
                                'name' => 'Collapsed Passage',
                                'description' => 'Undead creatures gather near a collapsed passage.',
                                'x' => 65,
                                'y' => 35,
                                'sort_order' => 1,
                                'enemies' => [
                                    ['key' => 'iceclaw-bear', 'quantity' => 1],
                                    ['key' => 'frostbound-knight', 'quantity' => 1],
                                ],
                            ],
                        ],
                    ],
                    [
                        'name' => 'Lower Tunnels',
                        'description' => 'The deeper tunnels are occupied by undead creatures.',
                        'sort_order' => 1,
                        'encounters' => [
                            [
                                'name' => 'Underground Threat',
                                'description' => 'Skeletons patrol the deepest tunnels.',
                                'x' => 25,
                                'y' => 70,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'glacier-troll', 'quantity' => 2],
                                ],
                            ],
                        ],
                    ],
                    [
                        'name' => 'Deep Excavation',
                        'description' => 'The oldest mining chambers conceal something dangerous.',
                        'sort_order' => 2,
                        'encounters' => [
                            [
                                'name' => 'Buried Guardians',
                                'description' => 'Ancient skeletons rise from the excavated chambers.',
                                'x' => 30,
                                'y' => 35,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'wyrm-of-the-peaks', 'quantity' => 1],
                                    ['key' => 'frostbound-knight', 'quantity' => 1],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Sunken Marsh',
                'slug' => 'sunken-marsh',
                'description' => 'A mist-covered swamp where dangerous creatures lurk beneath the water.',
                'type' => 'marsh',
                'difficulty' => 'easy',
                'x' => 12,
                'y' => 80,
                'sort_order' => 2,
                'experience_reward' => 125,
                'gold_reward' => 60,
                'requirements' => [],
                'stages' => [
                    [
                        'name' => 'Misty Shore',
                        'description' => 'The marsh begins along a quiet and foggy shoreline.',
                        'sort_order' => 0,
                        'encounters' => [
                            [
                                'name' => 'Marsh Wanderers',
                                'description' => 'Hostile creatures roam the shallow waters.',
                                'x' => 25,
                                'y' => 25,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'marsh-drifter', 'quantity' => 2],
                                ],
                            ],
                            [
                                'name' => 'Drowned Camp',
                                'description' => 'A ruined camp has become a hiding place for monsters.',
                                'x' => 70,
                                'y' => 35,
                                'sort_order' => 1,
                                'enemies' => [
                                    ['key' => 'bog-rotter', 'quantity' => 1],
                                    ['key' => 'marsh-drifter', 'quantity' => 1],
                                ],
                            ],
                        ],
                    ],
                    [
                        'name' => 'Flooded Crossing',
                        'description' => 'Deep water and hidden paths make crossing dangerous.',
                        'sort_order' => 1,
                        'encounters' => [
                            [
                                'name' => 'Swamp Raiders',
                                'description' => 'Creatures attack from the flooded reeds.',
                                'x' => 30,
                                'y' => 70,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'plague-leech', 'quantity' => 2],
                                ],
                            ],
                        ],
                    ],
                    [
                        'name' => 'Drowned Ruins',
                        'description' => 'Old ruins lie beneath the dark waters of the marsh.',
                        'sort_order' => 2,
                        'encounters' => [
                            [
                                'name' => 'Ruined Watchers',
                                'description' => 'Skeletons guard the submerged ruins.',
                                'x' => 25,
                                'y' => 30,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'mire-witch', 'quantity' => 1],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Ashen Quarry',
                'slug' => 'ashen-quarry',
                'description' => 'A scorched quarry surrounded by ash and abandoned machinery.',
                'type' => 'mine',
                'difficulty' => 'easy',
                'x' => 57,
                'y' => 82,
                'sort_order' => 3,
                'experience_reward' => 135,
                'gold_reward' => 65,
                'requirements' => [],
                'stages' => [
                    [
                        'name' => 'Burnt Outskirts',
                        'description' => 'The quarry outskirts are scattered with abandoned tools.',
                        'sort_order' => 0,
                        'encounters' => [
                            [
                                'name' => 'Quarry Scavengers',
                                'description' => 'Goblins search the remains of the old quarry.',
                                'x' => 20,
                                'y' => 30,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'ashen-imp', 'quantity' => 2],
                                ],
                            ],
                            [
                                'name' => 'Ashen Guards',
                                'description' => 'A brute protects the quarry entrance.',
                                'x' => 70,
                                'y' => 30,
                                'sort_order' => 1,
                                'enemies' => [
                                    ['key' => 'ember-hound', 'quantity' => 1],
                                    ['key' => 'ashen-imp', 'quantity' => 1],
                                ],
                            ],
                        ],
                    ],
                    [
                        'name' => 'Broken Excavation',
                        'description' => 'The central excavation is unstable and dangerous.',
                        'sort_order' => 1,
                        'encounters' => [
                            [
                                'name' => 'Dustbound Raiders',
                                'description' => 'Goblins and skeletons occupy the excavation.',
                                'x' => 30,
                                'y' => 70,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'cinderfiend', 'quantity' => 2],
                                ],
                            ],
                        ],
                    ],
                    [
                        'name' => 'Ashen Pit',
                        'description' => 'The deepest pit holds the quarry\'s most dangerous creatures.',
                        'sort_order' => 2,
                        'encounters' => [
                            [
                                'name' => 'Pit Guardians',
                                'description' => 'Undead guardians protect the deepest excavation.',
                                'x' => 25,
                                'y' => 35,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'magma-brute', 'quantity' => 1],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Ancient Dungeon',
                'slug' => 'ancient-dungeon',
                'description' => 'An ancient underground complex protected by forgotten guardians.',
                'type' => 'dungeon',
                'difficulty' => 'hard',
                'x' => 69,
                'y' => 28,
                'sort_order' => 6,
                'experience_reward' => 275,
                'gold_reward' => 125,
                'requirements' => [],
                'stages' => [
                    [
                        'name' => 'Outer Chambers',
                        'description' => 'The outer chambers are watched by ancient skeletons.',
                        'sort_order' => 0,
                        'encounters' => [
                            [
                                'name' => 'Forgotten Guardians',
                                'description' => 'Ancient guardians defend the dungeon entrance.',
                                'x' => 25,
                                'y' => 30,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'marsh-drifter', 'quantity' => 2],
                                ],
                            ],
                            [
                                'name' => 'Buried Sentinels',
                                'description' => 'More skeletons protect the outer chambers.',
                                'x' => 70,
                                'y' => 35,
                                'sort_order' => 1,
                                'enemies' => [
                                    ['key' => 'mire-witch', 'quantity' => 1],
                                    ['key' => 'bog-rotter', 'quantity' => 1],
                                ],
                            ],
                        ],
                    ],
                    [
                        'name' => 'Inner Sanctum',
                        'description' => 'A powerful brute protects the inner sanctum.',
                        'sort_order' => 1,
                        'encounters' => [
                            [
                                'name' => 'Ancient Guardian',
                                'description' => 'A brute leads the remaining dungeon guardians.',
                                'x' => 25,
                                'y' => 70,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'mire-abomination', 'quantity' => 2],
                                ],
                            ],
                        ],
                    ],
                    [
                        'name' => 'Forgotten Depths',
                        'description' => 'The deepest chambers contain the dungeon final guardians.',
                        'sort_order' => 2,
                        'encounters' => [
                            [
                                'name' => 'Depth Guardians',
                                'description' => 'Ancient skeletons defend the deepest chamber.',
                                'x' => 30,
                                'y' => 30,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'drowned-warden', 'quantity' => 1],
                                    ['key' => 'venomfang-crawler', 'quantity' => 1],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Frostpeak Pass',
                'slug' => 'frostpeak-pass',
                'description' => 'A frozen mountain pass where few travelers dare to venture.',
                'type' => 'mountain',
                'difficulty' => 'normal',
                'x' => 63,
                'y' => 53,
                'sort_order' => 4,
                'experience_reward' => 175,
                'gold_reward' => 85,
                'requirements' => [],
                'stages' => [
                    [
                        'name' => 'Frozen Trail',
                        'description' => 'A narrow trail winds through the frozen foothills.',
                        'sort_order' => 0,
                        'encounters' => [
                            [
                                'name' => 'Mountain Raiders',
                                'description' => 'Goblins patrol the icy trail.',
                                'x' => 25,
                                'y' => 30,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'frostfang-wolf', 'quantity' => 2],
                                ],
                            ],
                            [
                                'name' => 'Icebound Watch',
                                'description' => 'A brute blocks the path through the snow.',
                                'x' => 70,
                                'y' => 35,
                                'sort_order' => 1,
                                'enemies' => [
                                    ['key' => 'cursed-highlander', 'quantity' => 1],
                                    ['key' => 'frostfang-wolf', 'quantity' => 1],
                                ],
                            ],
                        ],
                    ],
                    [
                        'name' => 'Shattered Ridge',
                        'description' => 'The exposed ridge is guarded by dangerous creatures.',
                        'sort_order' => 1,
                        'encounters' => [
                            [
                                'name' => 'Ridge Stalkers',
                                'description' => 'Goblins hunt travelers along the ridge.',
                                'x' => 25,
                                'y' => 70,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'frozen-revenant', 'quantity' => 2],
                                ],
                            ],
                        ],
                    ],
                    [
                        'name' => 'Summit Approach',
                        'description' => 'The final ascent is protected by powerful guardians.',
                        'sort_order' => 2,
                        'encounters' => [
                            [
                                'name' => 'Summit Raiders',
                                'description' => 'A group of brutes guards the upper pass.',
                                'x' => 30,
                                'y' => 30,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'rimewing-harpy', 'quantity' => 1],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Ruined Coast',
                'slug' => 'ruined-coast',
                'description' => 'A desolate coastline scattered with the remains of forgotten settlements.',
                'type' => 'coast',
                'difficulty' => 'normal',
                'x' => 37,
                'y' => 88,
                'sort_order' => 5,
                'experience_reward' => 180,
                'gold_reward' => 90,
                'requirements' => [],
                'stages' => [
                    [
                        'name' => 'Broken Shore',
                        'description' => 'The coast is littered with wreckage and hostile scavengers.',
                        'sort_order' => 0,
                        'encounters' => [
                            [
                                'name' => 'Shoreline Scavengers',
                                'description' => 'Goblins search the remains of shipwrecks.',
                                'x' => 25,
                                'y' => 30,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'coastal-bandit', 'quantity' => 2],
                                ],
                            ],
                            [
                                'name' => 'Wreck Watchers',
                                'description' => 'Skeletons guard a wrecked vessel.',
                                'x' => 70,
                                'y' => 35,
                                'sort_order' => 1,
                                'enemies' => [
                                    ['key' => 'bandit-archer', 'quantity' => 1],
                                    ['key' => 'coastal-bandit', 'quantity' => 1],
                                ],
                            ],
                        ],
                    ],
                    [
                        'name' => 'Forgotten Harbor',
                        'description' => 'An abandoned harbor has become a hideout for monsters.',
                        'sort_order' => 1,
                        'encounters' => [
                            [
                                'name' => 'Harbor Raiders',
                                'description' => 'Goblins defend the old harbor.',
                                'x' => 30,
                                'y' => 70,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'bandit-raider', 'quantity' => 2],
                                ],
                            ],
                        ],
                    ],
                    [
                        'name' => 'Coastal Ruins',
                        'description' => 'The final ruins conceal the strongest coastal guardians.',
                        'sort_order' => 2,
                        'encounters' => [
                            [
                                'name' => 'Ruined Defenders',
                                'description' => 'Skeletons protect the old coastal ruins.',
                                'x' => 25,
                                'y' => 30,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'saltwater-horror', 'quantity' => 1],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Crystal Caverns',
                'slug' => 'crystal-caverns',
                'description' => 'A network of glittering caverns filled with dangerous underground creatures.',
                'type' => 'mine',
                'difficulty' => 'normal',
                'x' => 20,
                'y' => 21,
                'sort_order' => 7,
                'experience_reward' => 250,
                'gold_reward' => 115,
                'requirements' => [],
                'stages' => [
                    [
                        'name' => 'Crystal Entrance',
                        'description' => 'The first crystal chambers are guarded by goblins.',
                        'sort_order' => 0,
                        'encounters' => [
                            [
                                'name' => 'Crystal Scavengers',
                                'description' => 'Goblins search the crystal deposits.',
                                'x' => 25,
                                'y' => 30,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'briar-stalker', 'quantity' => 2],
                                ],
                            ],
                            [
                                'name' => 'Cavern Watch',
                                'description' => 'A brute guards the first crystal chamber.',
                                'x' => 70,
                                'y' => 35,
                                'sort_order' => 1,
                                'enemies' => [
                                    ['key' => 'moonfang-panther', 'quantity' => 1],
                                    ['key' => 'rootbound-guardian', 'quantity' => 1],
                                ],
                            ],
                        ],
                    ],
                    [
                        'name' => 'Glittering Depths',
                        'description' => 'The deeper caverns contain stronger guardians.',
                        'sort_order' => 1,
                        'encounters' => [
                            [
                                'name' => 'Crystal Guardians',
                                'description' => 'Skeletons patrol the glittering tunnels.',
                                'x' => 30,
                                'y' => 70,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'cursed-treant', 'quantity' => 2],
                                ],
                            ],
                        ],
                    ],
                    [
                        'name' => 'Crystal Heart',
                        'description' => 'The largest crystal formation lies deep underground.',
                        'sort_order' => 2,
                        'encounters' => [
                            [
                                'name' => 'Heart Sentinels',
                                'description' => 'Powerful guardians protect the crystal heart.',
                                'x' => 25,
                                'y' => 30,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'elderwood-sentinel', 'quantity' => 1],
                                    ['key' => 'cursed-treant', 'quantity' => 1],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Bandit Fortress',
                'slug' => 'bandit-fortress',
                'description' => 'A fortified stronghold occupied by dangerous raiders.',
                'type' => 'dungeon',
                'difficulty' => 'normal',
                'x' => 85,
                'y' => 72,
                'sort_order' => 8,
                'experience_reward' => 260,
                'gold_reward' => 120,
                'requirements' => [],
                'stages' => [
                    [
                        'name' => 'Outer Walls',
                        'description' => 'The fortress walls are watched by raiders.',
                        'sort_order' => 0,
                        'encounters' => [
                            [
                                'name' => 'Gate Patrol',
                                'description' => 'Goblins patrol the fortress gates.',
                                'x' => 25,
                                'y' => 30,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'coastal-bandit', 'quantity' => 2],
                                ],
                            ],
                            [
                                'name' => 'Wall Defenders',
                                'description' => 'A brute protects the outer wall.',
                                'x' => 70,
                                'y' => 35,
                                'sort_order' => 1,
                                'enemies' => [
                                    ['key' => 'bandit-archer', 'quantity' => 1],
                                    ['key' => 'bandit-raider', 'quantity' => 1],
                                ],
                            ],
                        ],
                    ],
                    [
                        'name' => 'Fortress Yard',
                        'description' => 'The inner yard is occupied by experienced defenders.',
                        'sort_order' => 1,
                        'encounters' => [
                            [
                                'name' => 'Yard Raiders',
                                'description' => 'Goblins defend the fortress yard.',
                                'x' => 30,
                                'y' => 70,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'drowned-corsair', 'quantity' => 2],
                                ],
                            ],
                        ],
                    ],
                    [
                        'name' => 'Command Hall',
                        'description' => 'The fortress command hall holds its strongest defenders.',
                        'sort_order' => 2,
                        'encounters' => [
                            [
                                'name' => 'Command Guards',
                                'description' => 'Brutes protect the command hall.',
                                'x' => 25,
                                'y' => 30,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'saltwater-horror', 'quantity' => 2],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Dragon\'s Nest',
                'slug' => 'dragons-nest',
                'description' => 'A remote mountain lair where the most dangerous creatures gather.',
                'type' => 'mountain',
                'difficulty' => 'hard',
                'x' => 92,
                'y' => 10,
                'sort_order' => 11,
                'experience_reward' => 500,
                'gold_reward' => 250,
                'requirements' => [],
                'stages' => [
                    [
                        'name' => 'Mountain Approach',
                        'description' => 'The path to the nest is guarded by powerful creatures.',
                        'sort_order' => 0,
                        'encounters' => [
                            [
                                'name' => 'Nest Raiders',
                                'description' => 'Goblins patrol the lower mountain paths.',
                                'x' => 25,
                                'y' => 30,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'ashen-doomguard', 'quantity' => 2],
                                ],
                            ],
                            [
                                'name' => 'Cliff Guardians',
                                'description' => 'Brutes guard the steep mountain cliffs.',
                                'x' => 70,
                                'y' => 35,
                                'sort_order' => 1,
                                'enemies' => [
                                    ['key' => 'magma-brute', 'quantity' => 1],
                                    ['key' => 'flamewing-drake', 'quantity' => 1],
                                ],
                            ],
                        ],
                    ],
                    [
                        'name' => 'Dragon Cliffs',
                        'description' => 'The cliffs surrounding the nest are full of ancient guardians.',
                        'sort_order' => 1,
                        'encounters' => [
                            [
                                'name' => 'Cliff Stalkers',
                                'description' => 'Skeletons guard the narrow mountain paths.',
                                'x' => 30,
                                'y' => 70,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'flamewing-drake', 'quantity' => 2],
                                ],
                            ],
                        ],
                    ],
                    [
                        'name' => 'The Nest',
                        'description' => 'The final chambers hold the strongest guardians of the mountain.',
                        'sort_order' => 2,
                        'encounters' => [
                            [
                                'name' => 'Ancient Wardens',
                                'description' => 'Skeletons protect the innermost nest.',
                                'x' => 25,
                                'y' => 30,
                                'sort_order' => 0,
                                'enemies' => [
                                    ['key' => 'elder-inferno-dragon', 'quantity' => 1],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        return array_merge($targets, self::additionalTargets());
    }
}
