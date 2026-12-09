<?php

use App\Actions\Game\GenerateGameWorld;
use App\Catalogs\Game\QuestCatalog;
use App\Catalogs\Game\WorldCatalog;
use App\Models\Encounter;
use App\Models\EncounterEnemy;
use App\Models\EnemyTemplate;
use App\Models\Game;
use App\Models\QuestObjective;
use App\Models\TargetRequirement;
use App\Models\TargetStage;
use App\Models\WorldRegion;
use Database\Seeders\Game\EnemySeeder;

beforeEach(function () {
    $this->seed(EnemySeeder::class);
});

it('generates the complete world and all quests for a game', function () {
    $game = Game::factory()->create();

    app(GenerateGameWorld::class)->handle($game);

    $worldCatalog = collect(WorldCatalog::all());

    $expectedRequirements = $worldCatalog
        ->concat(WorldCatalog::connections())
        ->sum(fn(array $target) => count($target['requirements']));

    $expectedStages = $worldCatalog
        ->concat(WorldCatalog::connections())
        ->sum(fn(array $target) => count($target['stages']));

    $expectedEncounters = $worldCatalog
        ->concat(WorldCatalog::connections())
        ->sum(fn(array $target) => collect($target['stages'])
            ->sum(fn(array $stage) => count($stage['encounters'])));

    $expectedEnemies = $worldCatalog
        ->concat(WorldCatalog::connections())
        ->sum(fn(array $target) => collect($target['stages'])
            ->sum(fn(array $stage) => collect($stage['encounters'])
                ->sum(fn(array $encounter) => collect($encounter['enemies'])
                    ->sum('quantity'))));

    expect($game->targets()->count())
        ->toBe($worldCatalog->count() + count(WorldCatalog::connections()))
        ->and($game->quests()->count())
        ->toBe(count(QuestCatalog::all()))
        ->and(TargetRequirement::whereHas(
            'target',
            fn($query) => $query->where('game_id', $game->id)
        )->count())->toBe($expectedRequirements)
        ->and(TargetStage::whereHas(
            'target',
            fn($query) => $query->where('game_id', $game->id)
        )->count())->toBe($expectedStages)
        ->and(Encounter::whereHas(
            'targetStage.target',
            fn($query) => $query->where('game_id', $game->id)
        )->count())->toBe($expectedEncounters)
        ->and(EncounterEnemy::whereHas(
            'encounter.targetStage.target',
            fn($query) => $query->where('game_id', $game->id)
        )->count())->toBe($expectedEnemies);
});

it('defines exactly three stages with two, one and one encounters for every target', function () {
    foreach (WorldCatalog::all() as $targetData) {
        expect($targetData['stages'])->toHaveCount(3)
            ->and(
                collect($targetData['stages'])
                    ->map(fn(array $stage) => count($stage['encounters']))
                    ->all()
            )->toBe([2, 1, 1]);
    }
});

it('generates targets using the world catalog data', function () {
    $game = Game::factory()->create();

    app(GenerateGameWorld::class)->handle($game);

    foreach (WorldCatalog::all() as $targetData) {
        $target = $game->targets()
            ->where('slug', $targetData['slug'])
            ->first();

        expect($target)->not->toBeNull()
            ->and($target->name)->toBe($targetData['name'])
            ->and($target->description)->toBe($targetData['description'])
            ->and($target->type)->toBe($targetData['type'])
            ->and($target->difficulty)->toBe($targetData['difficulty'])
            ->and($target->x)->toBe($targetData['x'])
            ->and($target->y)->toBe($targetData['y'])
            ->and($target->sort_order)->toBe($targetData['sort_order'])
            ->and($target->experience_reward)->toBe($targetData['experience_reward'])
            ->and($target->gold_reward)->toBe($targetData['gold_reward']);
    }
});

it('makes every target without requirements available initially', function () {
    $game = Game::factory()->create();

    app(GenerateGameWorld::class)->handle($game);

    foreach (WorldCatalog::all() as $targetData) {
        $target = $game->targets()
            ->where('slug', $targetData['slug'])
            ->firstOrFail();

        $expectedStatus = empty($targetData['requirements'])
            ? 'available'
            : 'locked';

        expect($target->status)->toBe($expectedStatus);
    }
});

it('generates target requirements with references to targets in the same game', function () {
    $game = Game::factory()->create();

    app(GenerateGameWorld::class)->handle($game);

    $targets = $game->targets()->get()->keyBy('slug');

    foreach (
        collect(WorldCatalog::all())
            ->concat(WorldCatalog::connections()) as $targetData
    ) {
        foreach ($targetData['requirements'] as $requirementData) {
            $target = $targets->get($targetData['slug']);

            $requiredTarget = $targets->get(
                $requirementData['required_target_slug']
            );

            $requirement = $target->requirements()
                ->where('type', $requirementData['type'])
                ->where('required_target_id', $requiredTarget->id)
                ->first();

            expect($requirement)->not->toBeNull()
                ->and($requirement->quantity)->toBe($requirementData['quantity'])
                ->and($requirement->requiredTarget->slug)
                ->toBe($requirementData['required_target_slug'])
                ->and($requirement->requiredTarget->game_id)->toBe($game->id);
        }
    }
});

it('generates stages and encounters with the correct initial statuses', function () {
    $game = Game::factory()->create();

    app(GenerateGameWorld::class)->handle($game);

    $catalogBySlug = collect(WorldCatalog::all())->keyBy('slug');

    foreach (
        $game->targets()
            ->whereNotNull('region_id')
            ->with('stages.encounters')
            ->get() as $target
    ) {
        $targetData = $catalogBySlug->get($target->slug);

        $targetIsAvailable = empty($targetData['requirements']);

        $firstStageSortOrder = collect($targetData['stages'])
            ->min('sort_order');

        foreach ($target->stages as $stage) {
            $stageShouldBeAvailable = $targetIsAvailable
                && $stage->sort_order === $firstStageSortOrder;

            expect($stage->status)->toBe(
                $stageShouldBeAvailable ? 'available' : 'locked'
            );

            foreach ($stage->encounters as $encounter) {
                expect($encounter->status)->toBe(
                    $stageShouldBeAvailable ? 'available' : 'locked'
                );
            }
        }
    }
});

it('generates encounters with their fixed catalog coordinates', function () {
    $game = Game::factory()->create();

    app(GenerateGameWorld::class)->handle($game);

    foreach (WorldCatalog::all() as $targetData) {
        $target = $game->targets()
            ->where('slug', $targetData['slug'])
            ->firstOrFail();

        foreach ($targetData['stages'] as $stageData) {
            $stage = $target->stages()
                ->where('sort_order', $stageData['sort_order'])
                ->firstOrFail();

            foreach ($stageData['encounters'] as $encounterData) {
                $encounter = $stage->encounters()
                    ->where('sort_order', $encounterData['sort_order'])
                    ->firstOrFail();

                expect($encounter->name)->toBe($encounterData['name'])
                    ->and($encounter->x)->toBe($encounterData['x'])
                    ->and($encounter->y)->toBe($encounterData['y']);
            }
        }
    }
});

it('generates enemies using database templates and initializes their combat state', function () {
    $game = Game::factory()->create();

    $enemyTemplates = EnemyTemplate::query()
        ->where('is_active', true)
        ->get()
        ->keyBy('slug');

    app(GenerateGameWorld::class)->handle($game);

    $encounters = Encounter::whereHas(
        'targetStage.target',
        fn($query) => $query->where('game_id', $game->id)
    )->with('enemies')->get();

    foreach ($encounters as $encounter) {
        foreach ($encounter->enemies as $enemy) {
            $template = $enemyTemplates->get($enemy->enemy_key);

            expect($template)->not->toBeNull()
                ->and($enemy->enemy_template_id)->toBe($template->id)
                ->and($enemy->name)->toBe($template->name)
                ->and($enemy->level)->toBe(1)
                ->and($enemy->max_health)->toBe($template->max_health)
                ->and($enemy->current_health)->toBe($template->max_health)
                ->and($enemy->attack)->toBe($template->attack)
                ->and($enemy->defense)->toBe($template->defense)
                ->and($enemy->experience_reward)->toBe($template->experience_reward)
                ->and($enemy->gold_reward)->toBe($template->gold_reward)
                ->and($enemy->edr)->toBe($template->effective_edr)
                ->and($enemy->boss_type)->toBe($template->boss_type)
                ->and($enemy->behavior)->toBe($template->behavior)
                ->and($enemy->abilities)->toBe($template->abilities)
                ->and($enemy->status)->toBe('alive');
        }
    }
});

it('generates enemy quantities and ordering from the world catalog', function () {
    $game = Game::factory()->create();

    app(GenerateGameWorld::class)->handle($game);

    foreach (WorldCatalog::all() as $targetData) {
        $target = $game->targets()
            ->where('slug', $targetData['slug'])
            ->firstOrFail();

        foreach ($targetData['stages'] as $stageData) {
            $stage = $target->stages()
                ->where('sort_order', $stageData['sort_order'])
                ->firstOrFail();

            foreach ($stageData['encounters'] as $encounterData) {
                $encounter = $stage->encounters()
                    ->where('sort_order', $encounterData['sort_order'])
                    ->firstOrFail();

                $expectedEnemies = collect($encounterData['enemies'])
                    ->flatMap(fn(array $enemyData) => array_fill(
                        0,
                        $enemyData['quantity'],
                        $enemyData['key'],
                    ))
                    ->values()
                    ->all();

                $actualEnemies = $encounter->enemies()
                    ->orderBy('sort_order')
                    ->pluck('enemy_key')
                    ->all();

                expect($actualEnemies)->toBe($expectedEnemies);
            }
        }
    }
});

it('keeps generated worlds isolated between games', function () {
    $firstGame = Game::factory()->create();
    $secondGame = Game::factory()->create();

    app(GenerateGameWorld::class)->handle($firstGame);
    app(GenerateGameWorld::class)->handle($secondGame);

    $firstTargets = $firstGame->targets()->orderBy('sort_order')->get();
    $secondTargets = $secondGame->targets()->orderBy('sort_order')->get();

    expect($firstTargets->pluck('slug')->all())
        ->toBe($secondTargets->pluck('slug')->all())
        ->and($firstTargets->pluck('id')->all())
        ->not->toBe($secondTargets->pluck('id')->all())
        ->and($firstGame->quests()->count())
        ->toBe(count(QuestCatalog::all()))
        ->and($secondGame->quests()->count())
        ->toBe(count(QuestCatalog::all()));
});

it('does not generate a world more than once for the same game', function () {
    $game = Game::factory()->create();

    $generator = app(GenerateGameWorld::class);

    $generator->handle($game);

    expect(fn() => $generator->handle($game))
        ->toThrow(LogicException::class);

    expect($game->targets()->count())
        ->toBe(count(WorldCatalog::all()) + count(WorldCatalog::connections()))
        ->and($game->quests()->count())
        ->toBe(count(QuestCatalog::all()));
});

it('generates the five world regions for a game', function () {
    $game = Game::factory()->create();

    app(GenerateGameWorld::class)->handle($game);

    $regions = WorldRegion::query()
        ->where('game_id', $game->id)
        ->orderBy('sort_order')
        ->get();

    expect($regions)->toHaveCount(5)
        ->and($regions->pluck('slug')->all())->toBe([
            'forsaken-coast',
            'drowned-marches',
            'hollowwood',
            'cursed-highlands',
            'ashen-dominion',
        ])
        ->and($regions->pluck('name')->all())->toBe([
            'The Forsaken Coast',
            'The Drowned Marches',
            'The Hollowwood',
            'The Cursed Highlands',
            'The Ashen Dominion',
        ]);
});

it('keeps generated regions isolated between games', function () {
    $firstGame = Game::factory()->create();
    $secondGame = Game::factory()->create();

    app(GenerateGameWorld::class)->handle($firstGame);
    app(GenerateGameWorld::class)->handle($secondGame);

    $firstRegions = WorldRegion::query()
        ->where('game_id', $firstGame->id)
        ->orderBy('sort_order')
        ->get();

    $secondRegions = WorldRegion::query()
        ->where('game_id', $secondGame->id)
        ->orderBy('sort_order')
        ->get();

    expect($firstRegions->pluck('slug')->all())
        ->toBe($secondRegions->pluck('slug')->all())
        ->and($firstRegions->pluck('id')->all())
        ->not->toBe($secondRegions->pluck('id')->all());
});

it('assigns every target to its catalog region', function () {
    $game = Game::factory()->create();

    app(GenerateGameWorld::class)->handle($game);

    $regionsBySlug = $game->regions()->get()->keyBy('slug');

    foreach (WorldCatalog::all() as $targetData) {
        $target = $game->targets()
            ->where('slug', $targetData['slug'])
            ->firstOrFail();

        expect($target->region_id)
            ->toBe($regionsBySlug[$targetData['region_slug']]->id)
            ->and($target->region->game_id)
            ->toBe($game->id);
    }
});

it('marks only main targets as main targets', function () {
    $game = Game::factory()->create();

    app(GenerateGameWorld::class)->handle($game);

    foreach (WorldCatalog::all() as $targetData) {
        $target = $game->targets()
            ->where('slug', $targetData['slug'])
            ->firstOrFail();

        expect((bool) $target->is_main)
            ->toBe($targetData['is_main']);
    }
});

it('keeps target region assignments isolated between games', function () {
    $firstGame = Game::factory()->create();
    $secondGame = Game::factory()->create();

    app(GenerateGameWorld::class)->handle($firstGame);
    app(GenerateGameWorld::class)->handle($secondGame);

    foreach (WorldCatalog::all() as $targetData) {
        $firstTarget = $firstGame->targets()
            ->where('slug', $targetData['slug'])
            ->firstOrFail();

        $secondTarget = $secondGame->targets()
            ->where('slug', $targetData['slug'])
            ->firstOrFail();

        expect($firstTarget->region_id)
            ->not->toBe($secondTarget->region_id)
            ->and($firstTarget->region->game_id)
            ->toBe($firstGame->id)
            ->and($secondTarget->region->game_id)
            ->toBe($secondGame->id);
    }
});

it('generates all five world connections for a game', function () {
    $game = Game::factory()->create();

    app(GenerateGameWorld::class)->handle($game);

    $connections = $game->connections()
        ->with('target')
        ->get();

    expect($connections)->toHaveCount(5)
        ->and($connections->pluck('target.slug')->all())->toBe([
            'coastal-passage',
            'northern-trail',
            'sunken-crossing',
            'highland-pass',
            'ashen-gate',
        ]);
});

it('locks the Ashen Gate until all outer region bosses are completed', function () {
    $game = Game::factory()->create();

    app(GenerateGameWorld::class)->handle($game);

    $connections = $game->connections()
        ->with('target')
        ->get()
        ->keyBy('target.slug');

    foreach (
        [
            'coastal-passage',
            'northern-trail',
            'sunken-crossing',
            'highland-pass',
        ] as $slug
    ) {
        expect($connections[$slug]->target->status)->toBe('available');
    }

    expect($connections['ashen-gate']->target->status)->toBe('locked');
});

it('generates the Ashen Gate requirements using main targets from the same game', function () {
    $game = Game::factory()->create();

    app(GenerateGameWorld::class)->handle($game);

    $gate = $game->targets()
        ->where('slug', 'ashen-gate')
        ->firstOrFail();

    $requiredTargetSlugs = [
        'bandit-fortress',
        'ancient-dungeon',
        'crystal-caverns',
        'abandoned-mine',
    ];

    $requirements = $gate->requirements()
        ->with('requiredTarget')
        ->get();

    expect($requirements)->toHaveCount(4)
        ->and($requirements->pluck('requiredTarget.slug')->all())
        ->toBe($requiredTargetSlugs);

    foreach ($requirements as $requirement) {
        expect($requirement->type)->toBe('target_completed')
            ->and($requirement->quantity)->toBe(1)
            ->and($requirement->requiredTarget->game_id)->toBe($game->id);
    }
});

it('connects the correct regions through all five connection targets', function () {
    $game = Game::factory()->create();

    app(GenerateGameWorld::class)->handle($game);

    $connections = $game->connections()
        ->with(['fromRegion', 'toRegion', 'target'])
        ->get()
        ->keyBy('target.slug');

    $expectedConnections = [
        'coastal-passage' => [
            'from' => 'forsaken-coast',
            'to' => 'drowned-marches',
        ],
        'northern-trail' => [
            'from' => 'forsaken-coast',
            'to' => 'hollowwood',
        ],
        'sunken-crossing' => [
            'from' => 'drowned-marches',
            'to' => 'cursed-highlands',
        ],
        'highland-pass' => [
            'from' => 'hollowwood',
            'to' => 'cursed-highlands',
        ],
        'ashen-gate' => [
            'from' => 'cursed-highlands',
            'to' => 'ashen-dominion',
        ],
    ];

    foreach ($expectedConnections as $slug => $expected) {
        $connection = $connections->get($slug);

        expect($connection)->not->toBeNull()
            ->and($connection->fromRegion->slug)->toBe($expected['from'])
            ->and($connection->toRegion->slug)->toBe($expected['to'])
            ->and($connection->target->slug)->toBe($slug);
    }
});

it('generates every connection target with its catalog stages and encounters', function () {
    $game = Game::factory()->create();

    app(GenerateGameWorld::class)->handle($game);

    foreach (WorldCatalog::connections() as $connectionData) {
        $target = $game->targets()
            ->with('stages.encounters')
            ->where('slug', $connectionData['slug'])
            ->firstOrFail();

        expect($target->type)->toBe('connection')
            ->and($target->region_id)->toBeNull()
            ->and($target->stages)->toHaveCount(count($connectionData['stages']));

        foreach ($connectionData['stages'] as $stageData) {
            $stage = $target->stages
                ->firstWhere('sort_order', $stageData['sort_order']);

            expect($stage)->not->toBeNull()
                ->and($stage->name)->toBe($stageData['name'])
                ->and($stage->encounters)->toHaveCount(count($stageData['encounters']))
                ->and($stage->encounters->pluck('name')->all())
                ->toBe(collect($stageData['encounters'])
                    ->pluck('name')
                    ->all());
        }
    }
});

it('generates connection enemies using the world catalog data', function () {
    $game = Game::factory()->create();

    app(GenerateGameWorld::class)->handle($game);

    foreach (WorldCatalog::connections() as $connectionData) {
        $target = $game->targets()
            ->where('slug', $connectionData['slug'])
            ->firstOrFail();

        foreach ($connectionData['stages'] as $stageData) {
            $stage = $target->stages()
                ->where('sort_order', $stageData['sort_order'])
                ->firstOrFail();

            foreach ($stageData['encounters'] as $encounterData) {
                $encounter = $stage->encounters()
                    ->where('sort_order', $encounterData['sort_order'])
                    ->firstOrFail();

                $expectedEnemies = collect($encounterData['enemies'])
                    ->flatMap(fn(array $enemyData) => array_fill(
                        0,
                        $enemyData['quantity'],
                        $enemyData['key'],
                    ))
                    ->values()
                    ->all();

                $actualEnemies = $encounter->enemies()
                    ->orderBy('sort_order')
                    ->pluck('enemy_key')
                    ->all();

                expect($actualEnemies)->toBe($expectedEnemies);
            }
        }
    }
});

it('keeps generated connections isolated between games', function () {
    $firstGame = Game::factory()->create();
    $secondGame = Game::factory()->create();

    app(GenerateGameWorld::class)->handle($firstGame);
    app(GenerateGameWorld::class)->handle($secondGame);

    $firstConnections = $firstGame->connections()
        ->with('target')
        ->get()
        ->keyBy('target.slug');

    $secondConnections = $secondGame->connections()
        ->with('target')
        ->get()
        ->keyBy('target.slug');

    expect($firstConnections->keys()->all())
        ->toBe($secondConnections->keys()->all());

    foreach ($firstConnections as $slug => $firstConnection) {
        $secondConnection = $secondConnections->get($slug);

        expect($firstConnection->id)
            ->not->toBe($secondConnection->id)
            ->and($firstConnection->game_id)
            ->toBe($firstGame->id)
            ->and($secondConnection->game_id)
            ->toBe($secondGame->id)
            ->and($firstConnection->target_id)
            ->not->toBe($secondConnection->target_id);
    }
});

it('generates connections using the world catalog data', function () {
    $game = Game::factory()->create();

    app(GenerateGameWorld::class)->handle($game);

    $connections = $game->connections()
        ->with(['fromRegion', 'toRegion', 'target'])
        ->get()
        ->keyBy('target.slug');

    foreach (WorldCatalog::connections() as $connectionData) {
        $connection = $connections->get($connectionData['slug']);

        expect($connection)->not->toBeNull()
            ->and($connection->fromRegion->slug)
            ->toBe($connectionData['from_region_slug'])
            ->and($connection->toRegion->slug)
            ->toBe($connectionData['to_region_slug'])
            ->and($connection->target->name)
            ->toBe($connectionData['name'])
            ->and($connection->target->slug)
            ->toBe($connectionData['slug'])
            ->and($connection->target->type)
            ->toBe($connectionData['type'])
            ->and($connection->target->difficulty)
            ->toBe($connectionData['difficulty'])
            ->and($connection->target->region_id)
            ->toBeNull()
            ->and($connection->target->is_main)
            ->toBeFalsy();
    }
});

it('generates connection positions for both connected regions', function () {
    $game = Game::factory()->create();

    app(GenerateGameWorld::class)->handle($game);

    $connections = $game->connections()
        ->with(['fromRegion', 'toRegion', 'target'])
        ->get()
        ->keyBy('target.slug');

    foreach (WorldCatalog::connections() as $connectionData) {
        $connection = $connections->get($connectionData['slug']);

        expect($connectionData)->toHaveKey('region_positions')
            ->and($connection)->not->toBeNull()
            ->and($connection->region_positions)
            ->toBe($connectionData['region_positions'])
            ->and($connection->region_positions)
            ->toHaveKeys([
                $connectionData['from_region_slug'],
                $connectionData['to_region_slug'],
            ]);
    }
});

it('uses only region-specific enemy keys in regional targets', function () {
    $enemiesByRegion = [
        'forsaken-coast' => [
            'coastal-bandit',
            'bandit-archer',
            'bandit-raider',
            'drowned-sailor',
            'drowned-corsair',
            'shore-stalker',
            'saltwater-horror',
            'reef-serpent',
        ],
        'drowned-marches' => [
            'marsh-drifter',
            'bog-rotter',
            'mire-witch',
            'plague-leech',
            'venomfang-crawler',
            'swamp-stalker',
            'mire-abomination',
            'drowned-warden',
        ],
        'hollowwood' => [
            'thornback-wolf',
            'ancient-stag',
            'briar-stalker',
            'rootbound-guardian',
            'hollowwood-dryad',
            'cursed-treant',
            'moonfang-panther',
            'elderwood-sentinel',
        ],
        'cursed-highlands' => [
            'frostfang-wolf',
            'iceclaw-bear',
            'frozen-revenant',
            'cursed-highlander',
            'frostbound-knight',
            'rimewing-harpy',
            'glacier-troll',
            'wyrm-of-the-peaks',
        ],
        'ashen-dominion' => [
            'ashen-imp',
            'ember-hound',
            'cinderfiend',
            'magma-brute',
            'infernal-cultist',
            'ashen-doomguard',
            'flamewing-drake',
            'elder-inferno-dragon',
        ],
    ];

    foreach (WorldCatalog::all() as $target) {
        $allowedEnemies = $enemiesByRegion[$target['region_slug']];

        expect($target['stages'])->toHaveCount(3);

        $encounters = collect($target['stages'])
            ->flatMap(fn(array $stage) => $stage['encounters']);

        expect($encounters)->toHaveCount(4);

        foreach ($encounters as $encounter) {
            foreach ($encounter['enemies'] as $enemy) {
                expect($allowedEnemies)->toContain($enemy['key']);
            }
        }
    }
});

it('keeps generated enemy snapshots independent from template changes', function () {
    $template = EnemyTemplate::query()
        ->where('slug', 'coastal-bandit')
        ->firstOrFail();

    $template->update([
        'max_health' => 999,
        'attack' => 999,
        'defense' => 999,
        'experience_reward' => 999,
        'gold_reward' => 999,
        'edr' => 99,
        'boss_type' => 'final_boss',
        'behavior' => 'berserker',
        'abilities' => [
            'active' => [
                [
                    'slug' => 'test-ability',
                ],
            ],
        ],
    ]);

    $game = Game::factory()->create();

    app(GenerateGameWorld::class)->handle($game);

    $enemy = EncounterEnemy::query()
        ->where('enemy_template_id', $template->id)
        ->firstOrFail();

    $originalSnapshot = $enemy->only([
        'name',
        'max_health',
        'attack',
        'defense',
        'experience_reward',
        'gold_reward',
        'edr',
        'boss_type',
        'behavior',
        'abilities',
    ]);

    $template->update([
        'max_health' => 1000,
        'attack' => 1000,
        'defense' => 1000,
        'experience_reward' => 1000,
        'gold_reward' => 1000,
        'edr' => 100,
        'boss_type' => 'regional_boss',
        'behavior' => 'defensive',
        'abilities' => [],
    ]);

    $enemy->refresh();

    expect($enemy->only([
        'name',
        'max_health',
        'attack',
        'defense',
        'experience_reward',
        'gold_reward',
        'edr',
        'boss_type',
        'behavior',
        'abilities',
    ]))->toBe($originalSnapshot);
});

it('does not generate enemies from inactive templates', function () {
    EnemyTemplate::query()
        ->where('slug', 'coastal-bandit')
        ->update(['is_active' => false]);

    $game = Game::factory()->create();

    expect(fn() => app(GenerateGameWorld::class)->handle($game))
        ->toThrow(LogicException::class);
});

it('does not generate enemies when a required template is missing', function () {
    EnemyTemplate::query()
        ->where('slug', 'coastal-bandit')
        ->delete();

    $game = Game::factory()->create();

    expect(fn() => app(GenerateGameWorld::class)->handle($game))
        ->toThrow(LogicException::class);
});

it('generates quests and objectives using the quest catalog', function () {
    $game = Game::factory()->create();

    app(GenerateGameWorld::class)->handle($game);

    foreach (QuestCatalog::all() as $questData) {
        $quest = $game->quests()
            ->where('slug', $questData['slug'])
            ->first();

        expect($quest)->not->toBeNull()
            ->and($quest->name)->toBe($questData['name'])
            ->and($quest->description)->toBe($questData['description'])
            ->and($quest->difficulty)->toBe($questData['difficulty'])
            ->and($quest->status)->toBe($questData['status'])
            ->and($quest->experience_reward)->toBe($questData['experience_reward'])
            ->and($quest->gold_reward)->toBe($questData['gold_reward'])
            ->and($quest->sort_order)->toBe($questData['sort_order'])
            ->and($quest->claimed_at)->toBeNull();

        expect($quest->objectives)->toHaveCount(
            count($questData['objectives'])
        );

        foreach ($questData['objectives'] as $index => $objectiveData) {
            $objective = $quest->objectives
                ->firstWhere('sort_order', $objectiveData['sort_order']);

            expect($objective)->not->toBeNull()
                ->and($objective->type)->toBe($objectiveData['type'])
                ->and($objective->target_type)
                ->toBe($objectiveData['target_type'] ?? null)
                ->and($objective->target_key)
                ->toBe($objectiveData['target_key'] ?? null)
                ->and($objective->required_quantity)
                ->toBe($objectiveData['required_quantity'])
                ->and($objective->current_quantity)->toBe(0);
        }
    }
});

it('generates objectives for all four regional boss targets', function () {
    $game = Game::factory()->create();

    app(GenerateGameWorld::class)->handle($game);

    $bossSlugs = [
        'bandit-fortress',
        'ancient-dungeon',
        'crystal-caverns',
        'abandoned-mine',
    ];

    $completedTargetSlugs = QuestObjective::query()
        ->whereHas('quest', fn($query) => $query->where('game_id', $game->id))
        ->where('type', 'complete_target')
        ->whereHas('target')
        ->with('target')
        ->get()
        ->pluck('target.slug')
        ->all();

    foreach ($bossSlugs as $bossSlug) {
        expect($completedTargetSlugs)->toContain($bossSlug);
    }
});

it('generates discovery objectives for all five world connections', function () {
    $game = Game::factory()->create();

    app(GenerateGameWorld::class)->handle($game);

    $connectionSlugs = [
        'coastal-passage',
        'northern-trail',
        'sunken-crossing',
        'highland-pass',
        'ashen-gate',
    ];

    $discoveryKeys = QuestObjective::query()
        ->whereHas('quest', fn($query) => $query->where('game_id', $game->id))
        ->where('type', 'discover_region')
        ->pluck('target_key')
        ->all();

    foreach ($connectionSlugs as $connectionSlug) {
        expect($discoveryKeys)->toContain($connectionSlug);
    }
});

it('generates a world completion objective requiring all thirty targets', function () {
    $game = Game::factory()->create();

    app(GenerateGameWorld::class)->handle($game);

    $objective = QuestObjective::query()
        ->whereHas('quest', fn($query) => $query->where('game_id', $game->id))
        ->where('type', 'complete_all_targets')
        ->first();

    expect($objective)->not->toBeNull()
        ->and($objective->required_quantity)->toBe(30)
        ->and($objective->current_quantity)->toBe(0);
});

it('reduces generated enemy attack and defense on easy difficulty', function () {
    $game = Game::factory()->create([
        'settings' => ['difficulty' => 'easy'],
    ]);

    $template = EnemyTemplate::query()
        ->where('slug', 'coastal-bandit')
        ->firstOrFail();

    app(GenerateGameWorld::class)->handle($game);

    $enemy = EncounterEnemy::query()
        ->where('enemy_key', 'coastal-bandit')
        ->whereHas(
            'encounter.targetStage.target',
            fn($query) => $query->where('game_id', $game->id)
        )
        ->firstOrFail();

    expect($enemy->attack)->toBe($template->attack - 2)
        ->and($enemy->defense)->toBe($template->defense - 1)
        ->and($template->fresh()->attack)->toBe($template->attack)
        ->and($template->fresh()->defense)->toBe($template->defense);
});

it('preserves enemy attack and defense on normal difficulty', function () {
    $game = Game::factory()->create([
        'settings' => ['difficulty' => 'normal'],
    ]);

    $template = EnemyTemplate::query()
        ->where('slug', 'coastal-bandit')
        ->firstOrFail();

    app(GenerateGameWorld::class)->handle($game);

    $enemy = EncounterEnemy::query()
        ->where('enemy_key', 'coastal-bandit')
        ->whereHas(
            'encounter.targetStage.target',
            fn($query) => $query->where('game_id', $game->id)
        )
        ->firstOrFail();

    expect($enemy->attack)->toBe($template->attack)
        ->and($enemy->defense)->toBe($template->defense);
});

it('increases generated enemy attack and defense on hard difficulty', function () {
    $game = Game::factory()->create([
        'settings' => ['difficulty' => 'hard'],
    ]);

    $template = EnemyTemplate::query()
        ->where('slug', 'coastal-bandit')
        ->firstOrFail();

    app(GenerateGameWorld::class)->handle($game);

    $enemy = EncounterEnemy::query()
        ->where('enemy_key', 'coastal-bandit')
        ->whereHas(
            'encounter.targetStage.target',
            fn($query) => $query->where('game_id', $game->id)
        )
        ->firstOrFail();

    expect($enemy->attack)->toBe($template->attack + 2)
        ->and($enemy->defense)->toBe($template->defense + 1)
        ->and($template->fresh()->attack)->toBe($template->attack)
        ->and($template->fresh()->defense)->toBe($template->defense);
});
