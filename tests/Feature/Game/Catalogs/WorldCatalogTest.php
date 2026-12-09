<?php

use App\Catalogs\Game\WorldCatalog;
use App\Models\EnemyTemplate;
use Database\Seeders\Game\EnemySeeder;

beforeEach(function () {
    $this->seed(EnemySeeder::class);
});

it('provides all world targets in the expected display order', function () {
    expect(collect(WorldCatalog::all())->pluck('slug')->all())->toBe([
        'ruined-coast',
        'shipwreck-cove',
        'smugglers-hideout',
        'blackwater-village',
        'bandit-fortress',
        'sunken-marsh',
        'flooded-village',
        'mire-of-whispers',
        'drowned-cemetery',
        'ancient-dungeon',
        'forgotten-forest',
        'spiders-hollow',
        'blighted-grove',
        'ancient-ruins',
        'crystal-caverns',
        'frostpeak-pass',
        'frozen-lake',
        'forsaken-outpost',
        'blackstone-quarry',
        'abandoned-mine',
        'ashen-quarry',
        'ember-fields',
        'obsidian-ruins',
        'burning-citadel',
        'dragons-nest',
    ]);
});

it('defines exactly three stages and four encounters for every target', function () {
    foreach (WorldCatalog::all() as $target) {
        expect($target['stages'])->toHaveCount(3);

        expect(array_map(
            fn(array $stage) => count($stage['encounters']),
            $target['stages'],
        ))->toBe([2, 1, 1]);
    }
});

it('assigns every target to the expected region', function () {
    $targets = collect(WorldCatalog::all())->keyBy('slug');

    $expectedRegions = [
        'forsaken-coast' => [
            'ruined-coast',
            'bandit-fortress',
        ],
        'drowned-marches' => [
            'sunken-marsh',
            'ancient-dungeon',
        ],
        'hollowwood' => [
            'forgotten-forest',
            'crystal-caverns',
        ],
        'cursed-highlands' => [
            'frostpeak-pass',
            'abandoned-mine',
        ],
        'ashen-dominion' => [
            'ashen-quarry',
            'dragons-nest',
        ],
    ];

    foreach ($expectedRegions as $regionSlug => $targetSlugs) {
        foreach ($targetSlugs as $targetSlug) {
            expect($targets[$targetSlug]['region_slug'])
                ->toBe($regionSlug);
        }
    }
});

it('marks only the main target in each region as a main target', function () {
    $targets = collect(WorldCatalog::all())->keyBy('slug');

    $mainTargets = [
        'bandit-fortress',
        'ancient-dungeon',
        'crystal-caverns',
        'abandoned-mine',
        'dragons-nest',
    ];

    foreach ($targets as $slug => $target) {
        expect($target['is_main'])->toBe(
            in_array($slug, $mainTargets, true)
        );
    }
});

it('makes all regular targets available without requirements', function () {
    foreach (WorldCatalog::all() as $target) {
        if ($target['is_main']) {
            continue;
        }

        expect($target['requirements'])->toBe([]);
    }
});

it('requires all regular targets in each outer region before unlocking its main target', function () {
    $targets = collect(WorldCatalog::all())->keyBy('slug');

    $requirements = [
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

    foreach ($requirements as $targetSlug => $requiredTargetSlugs) {
        expect(
            collect($targets[$targetSlug]['requirements'])
                ->pluck('required_target_slug')
                ->all()
        )->toBe($requiredTargetSlugs);
    }
});

it('defines valid target difficulties and coordinates', function () {
    foreach (WorldCatalog::all() as $target) {
        expect($target['difficulty'])->toBeIn(['easy', 'normal', 'hard'])
            ->and($target['x'])->toBeBetween(0, 100)
            ->and($target['y'])->toBeBetween(0, 100);
    }
});

it('defines valid encounter coordinates', function () {
    foreach (WorldCatalog::all() as $target) {
        foreach ($target['stages'] as $stage) {
            foreach ($stage['encounters'] as $encounter) {
                expect($encounter['x'])->toBeBetween(0, 100)
                    ->and($encounter['y'])->toBeBetween(0, 100);
            }
        }
    }
});

it('uses only enemies defined in the enemy catalog', function () {
    $this->seed(EnemySeeder::class);

    $enemyKeys = EnemyTemplate::query()
        ->where('is_active', true)
        ->pluck('slug')
        ->all();

    foreach (WorldCatalog::all() as $target) {
        foreach ($target['stages'] as $stage) {
            foreach ($stage['encounters'] as $encounter) {
                foreach ($encounter['enemies'] as $enemy) {
                    expect($enemy['key'])->toBeIn($enemyKeys)
                        ->and($enemy['quantity'])->toBeGreaterThan(0);
                }
            }
        }
    }
});

it('defines unique target slugs and display orders', function () {
    $targets = WorldCatalog::all();

    expect(array_unique(array_column($targets, 'slug')))->toHaveCount(25)
        ->and(array_unique(array_column($targets, 'sort_order')))->toHaveCount(25);
});

it('defines unique stage and encounter display orders', function () {
    foreach (WorldCatalog::all() as $target) {
        expect(array_unique(array_column($target['stages'], 'sort_order')))
            ->toHaveCount(3);

        foreach ($target['stages'] as $stage) {
            expect(array_unique(array_column($stage['encounters'], 'sort_order')))
                ->toHaveCount(count($stage['encounters']));
        }
    }
});

it('defines all connections between the five world regions', function () {
    $connections = collect(WorldCatalog::connections())->keyBy('slug');

    $expectedConnections = [
        'coastal-passage' => [
            'forsaken-coast',
            'drowned-marches',
        ],
        'northern-trail' => [
            'forsaken-coast',
            'hollowwood',
        ],
        'sunken-crossing' => [
            'drowned-marches',
            'cursed-highlands',
        ],
        'highland-pass' => [
            'hollowwood',
            'cursed-highlands',
        ],
        'ashen-gate' => [
            'cursed-highlands',
            'ashen-dominion',
        ],
    ];

    expect($connections->keys()->all())->toBe(array_keys($expectedConnections));

    foreach ($expectedConnections as $slug => [$fromRegion, $toRegion]) {
        expect($connections[$slug]['from_region_slug'])->toBe($fromRegion)
            ->and($connections[$slug]['to_region_slug'])->toBe($toRegion);
    }
});

it('defines the expected world regions', function () {
    expect(collect(WorldCatalog::regions())->pluck('slug')->all())->toBe([
        'forsaken-coast',
        'drowned-marches',
        'hollowwood',
        'cursed-highlands',
        'ashen-dominion',
    ]);
});

it('defines exactly five targets in every region', function () {
    $targets = collect(WorldCatalog::all());

    foreach (WorldCatalog::regions() as $region) {
        expect(
            $targets->where('region_slug', $region['slug'])->count()
        )->toBe(5);
    }

    expect($targets)->toHaveCount(25);
});

it('defines four regular targets and one main target in every region', function () {
    $targets = collect(WorldCatalog::all());

    foreach (WorldCatalog::regions() as $region) {
        $regionTargets = $targets->where('region_slug', $region['slug']);

        expect($regionTargets->where('is_main', false))->toHaveCount(4)
            ->and($regionTargets->where('is_main', true))->toHaveCount(1);
    }
});

it('defines unique target coordinates within every region', function () {
    $targets = collect(WorldCatalog::all());

    foreach (WorldCatalog::regions() as $region) {
        $regionTargets = $targets
            ->where('region_slug', $region['slug']);

        $coordinates = $regionTargets
            ->map(fn(array $target) => "{$target['x']}:{$target['y']}")
            ->all();

        expect(array_unique($coordinates))
            ->toHaveCount(5);
    }
});

it('defines unique encounter coordinates within every target', function () {
    foreach (WorldCatalog::all() as $target) {
        $coordinates = [];

        foreach ($target['stages'] as $stage) {
            foreach ($stage['encounters'] as $encounter) {
                $coordinates[] = "{$encounter['x']}:{$encounter['y']}";
            }
        }

        expect(array_unique($coordinates))
            ->toHaveCount(count($coordinates));
    }
});

it('defines unique coordinates for every world region', function () {
    $regions = WorldCatalog::regions();

    $coordinates = array_map(
        fn(array $region) => "{$region['x']}:{$region['y']}",
        $regions,
    );

    expect(array_unique($coordinates))->toHaveCount(5);
});
