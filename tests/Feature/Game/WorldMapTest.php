<?php

use App\Actions\Game\Combat\ApplyAttackOutcome;
use App\Actions\Game\Combat\AttackRoll;
use App\Actions\Game\Combat\CalculateDamage;
use App\Actions\Game\Combat\DetermineAttackOutcome;
use App\Actions\Game\GenerateGameWorld;
use App\Actions\Game\World\AdvanceWorldProgression;
use App\Models\Encounter;
use App\Models\EncounterEnemy;
use App\Models\Game;
use App\Models\Target;
use App\Models\User;
use App\Models\WorldRegion;
use Database\Seeders\Game\EnemySeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(EnemySeeder::class);
});

function createWorldMapTestContext(): array
{
    $user = User::factory()->create();

    $game = Game::factory()
        ->for($user)
        ->create();

    $game->hero()->create([
        'name' => 'Aldric',
        'level' => 1,
        'current_health' => 100,
        'max_health' => 100,
        'attack' => 10,
        'defense' => 5,
        'experience' => 0,
        'gold' => 0,
    ]);

    return [$user, $game];
}

function createWorldMapTestTarget(Game $game, array $attributes = []): Target
{
    return $game->targets()->create(array_merge([
        'name' => 'Ashen Forest',
        'slug' => 'ashen-forest',
        'description' => 'A dangerous forest covered in ash.',
        'type' => 'forest',
        'x' => 25,
        'y' => 40,
        'difficulty' => 'easy',
        'status' => 'available',
        'sort_order' => 0,
        'experience_reward' => 50,
        'gold_reward' => 25,
    ], $attributes));
}

function createWorldMapCombatPanelContext(): array
{
    [$user, $game] = createWorldMapTestContext();

    $target = createWorldMapTestTarget($game);

    $stage = $target->stages()->create([
        'name' => 'The Forest Entrance',
        'description' => 'The first stage.',
        'sort_order' => 0,
        'status' => 'available',
    ]);

    $encounter = $stage->encounters()->create([
        'name' => 'Forest Wolves',
        'description' => 'A pack of wolves.',
        'x' => 27,
        'y' => 64,
        'sort_order' => 0,
        'status' => 'available',
    ]);

    $livingEnemy = $encounter->enemies()->create([
        'enemy_key' => 'wolf',
        'name' => 'Grey Wolf',
        'level' => 2,
        'max_health' => 40,
        'current_health' => 30,
        'attack' => 8,
        'defense' => 3,
        'experience_reward' => 15,
        'gold_reward' => 5,
        'status' => 'alive',
        'sort_order' => 0,
    ]);

    $defeatedEnemy = $encounter->enemies()->create([
        'enemy_key' => 'bandit',
        'name' => 'Forest Bandit',
        'level' => 3,
        'max_health' => 50,
        'current_health' => 0,
        'attack' => 10,
        'defense' => 4,
        'experience_reward' => 20,
        'gold_reward' => 8,
        'status' => 'defeated',
        'sort_order' => 1,
    ]);

    return [
        $user,
        $game,
        $encounter,
        $livingEnemy,
        $defeatedEnemy,
    ];
}

function createWorldMapTestRegion(
    Game $game,
    array $attributes = [],
): WorldRegion {
    return $game->regions()->create(array_merge([
        'name' => 'The Forsaken Coast',
        'slug' => 'forsaken-coast',
        'description' => 'A rugged coastal region.',
        'sort_order' => 0,
    ], $attributes));
}

function createWorldMapTestRegionalTarget(
    Game $game,
    WorldRegion $region,
    array $attributes = [],
): Target {
    $target = createWorldMapTestTarget($game, $attributes);

    $target->region()->associate($region);
    $target->save();

    return $target;
}

function completeWorldMapConnection(Game $game): void
{
    $connection = $game->connections()
        ->whereHas('target', fn($query) => $query->where('slug', 'coastal-passage'))
        ->with('target.stages.encounters')
        ->firstOrFail();

    foreach ($connection->target->stages as $stage) {
        $stage->encounters()->update([
            'status' => 'completed',
        ]);
    }

    $connection->target->update([
        'status' => 'completed',
    ]);
}

function completeWorldMapProgressionTarget(Game $game, string $slug): Target
{
    $target = $game->targets()
        ->where('slug', $slug)
        ->with('stages.encounters')
        ->firstOrFail();

    foreach ($target->stages as $stage) {
        $stage->encounters()->update([
            'status' => 'completed',
        ]);

        $stage->update([
            'status' => 'completed',
        ]);
    }

    $lastStage = $target->stages
        ->sortBy('sort_order')
        ->last();

    $lastEncounter = $lastStage->encounters
        ->sortBy('sort_order')
        ->last();

    $lastEncounter->refresh();

    app(AdvanceWorldProgression::class)->execute($lastEncounter);

    return $target->refresh();
}

it('positions target markers using their map coordinates and exposes their status on the region map', function () {
    [$user, $game] = createWorldMapTestContext();

    $region = createWorldMapTestRegion($game);

    createWorldMapTestRegionalTarget($game, $region, [
        'name' => 'Ashen Forest',
        'slug' => 'ashen-forest',
        'x' => 27,
        'y' => 64,
        'status' => 'available',
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterRegion', $region->id)
        ->assertSee('Ashen Forest')
        ->assertSee('left: 27%; top: 64%;')
        ->assertSee('available');
});

it('displays target hover details on the region map', function () {
    [$user, $game] = createWorldMapTestContext();

    $region = createWorldMapTestRegion($game);

    createWorldMapTestRegionalTarget($game, $region, [
        'name' => 'Ashen Forest',
        'slug' => 'ashen-forest',
        'description' => 'A dangerous forest covered in ash.',
        'status' => 'available',
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterRegion', $region->id)
        ->assertSee('Ashen Forest')
        ->assertSee('A dangerous forest covered in ash.')
        ->assertSee('Available');
});

it('opens the target map when an available location is selected', function () {
    [$user, $game] = createWorldMapTestContext();

    $target = createWorldMapTestTarget($game);

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $target->id)
        ->assertSet('mapLevel', 'target')
        ->assertSet('selectedTargetId', $target->id);
});

it('does not open a locked location', function () {
    [$user, $game] = createWorldMapTestContext();

    $target = createWorldMapTestTarget($game, [
        'status' => 'locked',
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $target->id)
        ->assertSet('mapLevel', 'world')
        ->assertSet('selectedTargetId', null);
});

it('does not allow opening another players target map', function () {
    [$user, $game] = createWorldMapTestContext();

    $otherGame = Game::factory()->create();

    $target = createWorldMapTestTarget($otherGame);

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $target->id)
        ->assertSet('mapLevel', 'world')
        ->assertSet('selectedTargetId', null);
});

it('returns to the world map and clears the selected target', function () {
    [$user, $game] = createWorldMapTestContext();

    $target = createWorldMapTestTarget($game);

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $target->id)
        ->call('backToWorldMap')
        ->assertSet('mapLevel', 'world')
        ->assertSet('selectedTargetId', null);
});

it('loads only the selected targets stages in their configured order', function () {
    [$user, $game] = createWorldMapTestContext();

    $target = createWorldMapTestTarget($game);

    $target->stages()->create([
        'name' => 'The Final Passage',
        'description' => 'The final stage.',
        'sort_order' => 2,
        'status' => 'locked',
    ]);

    $target->stages()->create([
        'name' => 'The Forest Entrance',
        'description' => 'The first stage.',
        'sort_order' => 0,
        'status' => 'available',
    ]);

    $target->stages()->create([
        'name' => 'The Deep Woods',
        'description' => 'The second stage.',
        'sort_order' => 1,
        'status' => 'locked',
    ]);

    $otherTarget = createWorldMapTestTarget($game, [
        'name' => 'Forgotten Ruins',
        'slug' => 'forgotten-ruins',
        'sort_order' => 1,
    ]);

    $otherTarget->stages()->create([
        'name' => 'Ruins Entrance',
        'description' => 'A different target stage.',
        'sort_order' => 0,
        'status' => 'available',
    ]);

    $component = Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $target->id)
        ->assertSet('mapLevel', 'target')
        ->assertSet('selectedTargetId', $target->id);

    $stages = $component->instance()
        ->selectedTarget()
        ->stages;

    expect($stages->pluck('name')->all())->toBe([
        'The Forest Entrance',
        'The Deep Woods',
        'The Final Passage',
    ]);

    expect($stages->pluck('target_id')->unique()->all())->toBe([
        $target->id,
    ]);
});

it('positions encounter markers using their coordinates and exposes their status', function () {
    [$user, $game] = createWorldMapTestContext();

    $target = createWorldMapTestTarget($game);

    $stage = $target->stages()->create([
        'name' => 'The Forest Entrance',
        'description' => 'The first stage.',
        'sort_order' => 0,
        'status' => 'available',
    ]);

    $stage->encounters()->create([
        'name' => 'Forest Wolves',
        'description' => 'A pack of wolves.',
        'x' => 32,
        'y' => 58,
        'sort_order' => 0,
        'status' => 'available',
    ]);

    $stage->encounters()->create([
        'name' => 'Ancient Guardian',
        'description' => 'A powerful guardian.',
        'x' => 76,
        'y' => 24,
        'sort_order' => 1,
        'status' => 'locked',
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $target->id)
        ->assertSee('Forest Wolves')
        ->assertSee('Ancient Guardian')
        ->assertSeeHtml('left: 32%; top: 58%;')
        ->assertSeeHtml('data-status="available"')
        ->assertSeeHtml('left: 76%; top: 24%;')
        ->assertSeeHtml('data-status="locked"');
});

it('displays encounter hover details on the target map', function () {
    [$user, $game] = createWorldMapTestContext();

    $target = createWorldMapTestTarget($game);

    $stage = $target->stages()->create([
        'name' => 'The Forest Entrance',
        'description' => 'The first stage.',
        'sort_order' => 0,
        'status' => 'available',
    ]);

    $encounter = $stage->encounters()->create([
        'name' => 'Forest Wolves',
        'description' => 'A pack of dangerous wolves.',
        'x' => 32,
        'y' => 58,
        'sort_order' => 0,
        'status' => 'available',
    ]);

    $encounter->enemies()->createMany([
        [
            'enemy_key' => 'grey_wolf',
            'name' => 'Grey Wolf',
            'level' => 2,
            'max_health' => 40,
            'current_health' => 40,
            'attack' => 8,
            'defense' => 3,
            'experience_reward' => 15,
            'gold_reward' => 5,
            'status' => 'alive',
            'sort_order' => 0,
        ],
        [
            'enemy_key' => 'dire_wolf',
            'name' => 'Dire Wolf',
            'level' => 3,
            'max_health' => 60,
            'current_health' => 60,
            'attack' => 12,
            'defense' => 5,
            'experience_reward' => 25,
            'gold_reward' => 10,
            'status' => 'alive',
            'sort_order' => 1,
        ],
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $target->id)
        ->assertSee('Forest Wolves')
        ->assertSee('The Forest Entrance')
        ->assertSee('A pack of dangerous wolves.')
        ->assertSee('Available')
        ->assertSee('2 enemies');
});

it('displays only encounters belonging to the selected target', function () {
    [$user, $game] = createWorldMapTestContext();

    $target = createWorldMapTestTarget($game);

    $stage = $target->stages()->create([
        'name' => 'The Forest Entrance',
        'description' => 'The first stage.',
        'sort_order' => 0,
        'status' => 'available',
    ]);

    $stage->encounters()->create([
        'name' => 'Forest Wolves',
        'description' => 'A pack of wolves.',
        'x' => 27,
        'y' => 64,
        'sort_order' => 0,
        'status' => 'available',
    ]);

    $otherTarget = createWorldMapTestTarget($game, [
        'name' => 'Forgotten Ruins',
        'slug' => 'forgotten-ruins',
        'sort_order' => 1,
    ]);

    $otherStage = $otherTarget->stages()->create([
        'name' => 'Ruins Entrance',
        'description' => 'The entrance to the ruins.',
        'sort_order' => 0,
        'status' => 'available',
    ]);

    $otherStage->encounters()->create([
        'name' => 'Ruins Guardians',
        'description' => 'Ancient guardians.',
        'x' => 50,
        'y' => 50,
        'sort_order' => 0,
        'status' => 'available',
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $target->id)
        ->assertSee('Forest Wolves')
        ->assertDontSee('Ruins Guardians');
});

it('displays encounters in their configured stage and encounter order', function () {
    [$user, $game] = createWorldMapTestContext();

    $target = createWorldMapTestTarget($game);

    $secondStage = $target->stages()->create([
        'name' => 'The Deep Woods',
        'description' => 'The second stage.',
        'sort_order' => 1,
        'status' => 'locked',
    ]);

    $secondStage->encounters()->create([
        'name' => 'Forest Bears',
        'description' => 'A group of bears.',
        'x' => 70,
        'y' => 70,
        'sort_order' => 1,
        'status' => 'locked',
    ]);

    $secondStage->encounters()->create([
        'name' => 'Forest Spiders',
        'description' => 'Giant spiders.',
        'x' => 60,
        'y' => 60,
        'sort_order' => 0,
        'status' => 'locked',
    ]);

    $firstStage = $target->stages()->create([
        'name' => 'The Forest Entrance',
        'description' => 'The first stage.',
        'sort_order' => 0,
        'status' => 'available',
    ]);

    $firstStage->encounters()->create([
        'name' => 'Forest Wolves',
        'description' => 'A pack of wolves.',
        'x' => 20,
        'y' => 30,
        'sort_order' => 1,
        'status' => 'available',
    ]);

    $firstStage->encounters()->create([
        'name' => 'Forest Bandits',
        'description' => 'A group of bandits.',
        'x' => 30,
        'y' => 40,
        'sort_order' => 0,
        'status' => 'available',
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $target->id)
        ->assertSeeInOrder([
            'Forest Bandits',
            'Forest Wolves',
            'Forest Spiders',
            'Forest Bears',
        ]);
});

it('allows selecting available encounters but rejects locked encounters', function () {
    [$user, $game] = createWorldMapTestContext();

    $target = createWorldMapTestTarget($game);

    $stage = $target->stages()->create([
        'name' => 'The Forest Entrance',
        'description' => 'The first stage.',
        'sort_order' => 0,
        'status' => 'available',
    ]);

    $availableEncounter = $stage->encounters()->create([
        'name' => 'Forest Wolves',
        'description' => 'A pack of wolves.',
        'x' => 27,
        'y' => 64,
        'sort_order' => 0,
        'status' => 'available',
    ]);

    $lockedEncounter = $stage->encounters()->create([
        'name' => 'Forest Troll',
        'description' => 'A dangerous troll.',
        'x' => 50,
        'y' => 50,
        'sort_order' => 1,
        'status' => 'locked',
    ]);

    $component = Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $target->id);

    $component
        ->call('selectEncounter', $lockedEncounter->id)
        ->assertSet('selectedEncounterId', null);

    $component
        ->call('selectEncounter', $availableEncounter->id)
        ->assertSet('selectedEncounterId', $availableEncounter->id);
});

it('displays the location overview when no encounter is selected', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    $target = $game->targets()
        ->where('status', 'available')
        ->firstOrFail();

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $target->id)
        ->assertSet('mapLevel', 'target')
        ->assertSee('Location')
        ->assertSee($target->name)
        ->assertSeeText('Select an available encounter')
        ->assertDontSee('No Encounter Selected')
        ->assertDontSee('Start Battle')
        ->assertDontSee('Battle in Progress');
});

it('displays the selected encounter details and its enemies', function () {
    [$user, $game] = createWorldMapTestContext();

    $target = createWorldMapTestTarget($game);

    $stage = $target->stages()->create([
        'name' => 'The Forest Entrance',
        'description' => 'The first stage.',
        'sort_order' => 0,
        'status' => 'available',
    ]);

    $encounter = $stage->encounters()->create([
        'name' => 'Forest Wolves',
        'description' => 'A pack of dangerous wolves.',
        'x' => 27,
        'y' => 64,
        'sort_order' => 0,
        'status' => 'available',
    ]);

    $encounter->enemies()->create([
        'enemy_key' => 'wolf',
        'name' => 'Grey Wolf',
        'level' => 2,
        'max_health' => 40,
        'current_health' => 40,
        'attack' => 8,
        'defense' => 3,
        'experience_reward' => 15,
        'gold_reward' => 5,
        'status' => 'alive',
        'sort_order' => 0,
    ]);

    $encounter->enemies()->create([
        'enemy_key' => 'dire_wolf',
        'name' => 'Dire Wolf',
        'level' => 3,
        'max_health' => 60,
        'current_health' => 45,
        'attack' => 12,
        'defense' => 5,
        'experience_reward' => 25,
        'gold_reward' => 10,
        'status' => 'alive',
        'sort_order' => 1,
    ]);

    $component = Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $target->id)
        ->call('selectEncounter', $encounter->id);

    $component
        ->assertSee('Forest Wolves')
        ->assertSee('A pack of dangerous wolves.')
        ->assertSee('Grey Wolf')
        ->assertSee('Dire Wolf')
        ->assertSee('Lv. 2')
        ->assertSee('Lv. 3')
        ->assertSee('Start Battle');

    $text = preg_replace('/\s+/', ' ', strip_tags($component->html()));

    expect($text)
        ->toContain('40 / 40')
        ->toContain('45 / 60');
});

it('displays only enemies belonging to the selected encounter', function () {
    [$user, $game] = createWorldMapTestContext();

    $target = createWorldMapTestTarget($game);

    $stage = $target->stages()->create([
        'name' => 'The Forest Entrance',
        'description' => 'The first stage.',
        'sort_order' => 0,
        'status' => 'available',
    ]);

    $firstEncounter = $stage->encounters()->create([
        'name' => 'Forest Wolves',
        'description' => 'A pack of wolves.',
        'x' => 27,
        'y' => 64,
        'sort_order' => 0,
        'status' => 'available',
    ]);

    $firstEncounter->enemies()->create([
        'enemy_key' => 'wolf',
        'name' => 'Grey Wolf',
        'level' => 2,
        'max_health' => 40,
        'current_health' => 40,
        'attack' => 8,
        'defense' => 3,
        'experience_reward' => 15,
        'gold_reward' => 5,
        'status' => 'alive',
        'sort_order' => 0,
    ]);

    $secondEncounter = $stage->encounters()->create([
        'name' => 'Forest Bandits',
        'description' => 'A group of bandits.',
        'x' => 50,
        'y' => 50,
        'sort_order' => 1,
        'status' => 'available',
    ]);

    $secondEncounter->enemies()->create([
        'enemy_key' => 'bandit',
        'name' => 'Forest Bandit',
        'level' => 3,
        'max_health' => 50,
        'current_health' => 50,
        'attack' => 10,
        'defense' => 4,
        'experience_reward' => 20,
        'gold_reward' => 8,
        'status' => 'alive',
        'sort_order' => 0,
    ]);

    $component = Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $target->id)
        ->call('selectEncounter', $firstEncounter->id);

    expect(
        $component->instance()->selectedEncounter()?->enemies
            ->pluck('name')
            ->all()
    )->toBe(['Grey Wolf']);
});

it('allows starting an available encounter from the encounter panel', function () {
    [$user, $game] = createWorldMapTestContext();

    $target = createWorldMapTestTarget($game);

    $stage = $target->stages()->create([
        'name' => 'The Forest Entrance',
        'description' => 'The first stage.',
        'sort_order' => 0,
        'status' => 'available',
    ]);

    $encounter = $stage->encounters()->create([
        'name' => 'Forest Wolves',
        'description' => 'A pack of wolves.',
        'x' => 27,
        'y' => 64,
        'sort_order' => 0,
        'status' => 'available',
    ]);

    $encounter->enemies()->create([
        'enemy_key' => 'wolf',
        'name' => 'Grey Wolf',
        'level' => 2,
        'max_health' => 40,
        'current_health' => 40,
        'attack' => 8,
        'defense' => 3,
        'experience_reward' => 15,
        'gold_reward' => 5,
        'status' => 'alive',
        'sort_order' => 0,
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $target->id)
        ->call('selectEncounter', $encounter->id)
        ->assertSee('Start Battle')
        ->assertDontSee('Battle in Progress')
        ->assertDontSee('Retreat');
});

it('displays encounter enemies in their configured order', function () {
    [$user, $game] = createWorldMapTestContext();

    $target = createWorldMapTestTarget($game);

    $stage = $target->stages()->create([
        'name' => 'The Forest Entrance',
        'description' => 'The first stage.',
        'sort_order' => 0,
        'status' => 'available',
    ]);

    $encounter = $stage->encounters()->create([
        'name' => 'Forest Wolves',
        'description' => 'A pack of wolves.',
        'x' => 27,
        'y' => 64,
        'sort_order' => 0,
        'status' => 'available',
    ]);

    $encounter->enemies()->create([
        'enemy_key' => 'alpha_wolf',
        'name' => 'Alpha Wolf',
        'level' => 3,
        'max_health' => 60,
        'current_health' => 60,
        'attack' => 12,
        'defense' => 5,
        'experience_reward' => 25,
        'gold_reward' => 10,
        'status' => 'alive',
        'sort_order' => 2,
    ]);

    $encounter->enemies()->create([
        'enemy_key' => 'grey_wolf',
        'name' => 'Grey Wolf',
        'level' => 2,
        'max_health' => 40,
        'current_health' => 40,
        'attack' => 8,
        'defense' => 3,
        'experience_reward' => 15,
        'gold_reward' => 5,
        'status' => 'alive',
        'sort_order' => 0,
    ]);

    $encounter->enemies()->create([
        'enemy_key' => 'young_wolf',
        'name' => 'Young Wolf',
        'level' => 1,
        'max_health' => 25,
        'current_health' => 25,
        'attack' => 5,
        'defense' => 2,
        'experience_reward' => 10,
        'gold_reward' => 3,
        'status' => 'alive',
        'sort_order' => 1,
    ]);

    $component = Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $target->id)
        ->call('selectEncounter', $encounter->id);

    expect(
        $component->instance()->selectedEncounter()?->enemies
            ->pluck('name')
            ->all()
    )->toBe([
        'Grey Wolf',
        'Young Wolf',
        'Alpha Wolf',
    ]);
});

it('allows selecting a living enemy during combat', function () {
    [$user,, $encounter, $livingEnemy] = createWorldMapCombatPanelContext();

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $encounter->targetStage->target_id)
        ->call('selectEncounter', $encounter->id)
        ->call('startBattle')
        ->call('selectEnemy', $livingEnemy->id)
        ->assertSet('selectedEnemyId', $livingEnemy->id);
});

it('does not allow selecting a defeated enemy during combat', function () {
    [$user,, $encounter, $livingEnemy, $defeatedEnemy] = createWorldMapCombatPanelContext();

    $component = Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $encounter->targetStage->target_id)
        ->call('selectEncounter', $encounter->id)
        ->call('startBattle')
        ->assertSet('selectedEnemyId', $livingEnemy->id);

    EncounterEnemy::query()
        ->whereKey($defeatedEnemy->id)
        ->update([
            'status' => 'defeated',
            'current_health' => 0,
        ]);

    expect($defeatedEnemy->fresh()->status)->toBe('defeated')
        ->and($defeatedEnemy->fresh()->current_health)->toBe(0);

    $component
        ->call('selectEnemy', $defeatedEnemy->id)
        ->assertSet('selectedEnemyId', $livingEnemy->id);
});

it('disables the attack button when no enemy is selected', function () {
    [$user,, $encounter] = createWorldMapCombatPanelContext();

    $component = Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $encounter->targetStage->target_id)
        ->call('selectEncounter', $encounter->id)
        ->call('startBattle')
        ->set('selectedEnemyId', null);

    expect($component->html())
        ->toMatch('/<button\b(?=[^>]*\bwire:click="attack")(?=[^>]*\sdisabled(?:\s|=|>))[^>]*>/');
});

it('enables the attack button after selecting a living enemy', function () {
    [$user,, $encounter, $livingEnemy] = createWorldMapCombatPanelContext();

    $component = Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $encounter->targetStage->target_id)
        ->call('selectEncounter', $encounter->id)
        ->call('startBattle')
        ->call('selectEnemy', $livingEnemy->id);

    $component->assertSet('selectedEnemyId', $livingEnemy->id);

    expect($component->html())
        ->not->toMatch('/<button\b(?=[^>]*\bwire:click="attack")(?=[^>]*\sdisabled(?:\s|=|>))[^>]*>/');
});

it('displays the retreat button during an active encounter', function () {
    [$user,, $encounter] = createWorldMapCombatPanelContext();

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $encounter->targetStage->target_id)
        ->call('selectEncounter', $encounter->id)
        ->call('startBattle')
        ->assertSet('isInCombat', true)
        ->assertSee('Battle in Progress')
        ->assertSee('Retreat');
});

it('displays the empty combat log message before the first attack', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    $target = $game->targets()
        ->where('status', 'available')
        ->firstOrFail();

    $encounter = $target->stages()
        ->with('encounters')
        ->get()
        ->flatMap(fn($stage) => $stage->encounters)
        ->first(fn($encounter) => $encounter->status === 'available');

    expect($encounter)->not->toBeNull();

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $target->id)
        ->call('selectEncounter', $encounter->id)
        ->call('startBattle')
        ->assertSet('mapLevel', 'combat')
        ->assertSet('isInCombat', true)
        ->assertSee('Combat Log')
        ->assertSee('No recent events. Your journey awaits.');
});

it('stores combat log entries', function () {
    [$user,, $encounter] = createWorldMapCombatPanelContext();

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $encounter->targetStage->target_id)
        ->call('selectEncounter', $encounter->id)
        ->set('combatLog', [
            [
                'attacker' => 'hero',
                'enemy_id' => 1,
                'name' => 'Grey Wolf',
                'outcome' => 'normal_hit',
                'damage' => 12,
            ],
            [
                'attacker' => 'enemy',
                'enemy_id' => 1,
                'name' => 'Grey Wolf',
                'outcome' => 'heavy_strike',
                'damage' => 8,
            ],
        ])
        ->assertSet('combatLog.0.attacker', 'hero')
        ->assertSet('combatLog.0.name', 'Grey Wolf')
        ->assertSet('combatLog.0.outcome', 'normal_hit')
        ->assertSet('combatLog.0.damage', 12)
        ->assertSet('combatLog.1.attacker', 'enemy')
        ->assertSet('combatLog.1.name', 'Grey Wolf')
        ->assertSet('combatLog.1.outcome', 'heavy_strike')
        ->assertSet('combatLog.1.damage', 8);
});

it('clears the combat log when selecting another encounter', function () {
    [$user, $game, $firstEncounter] = createWorldMapCombatPanelContext();

    $stage = $firstEncounter->targetStage;

    $secondEncounter = $stage->encounters()->create([
        'name' => 'Forest Bandits',
        'description' => 'A group of bandits.',
        'x' => 50,
        'y' => 50,
        'sort_order' => 1,
        'status' => 'available',
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $firstEncounter->targetStage->target_id)
        ->call('selectEncounter', $firstEncounter->id)
        ->set('combatLog', [
            [
                'attacker' => 'hero',
                'enemy_id' => 1,
                'name' => 'Grey Wolf',
                'outcome' => 'normal_hit',
                'damage' => 12,
            ],
        ])
        ->call('selectEncounter', $secondEncounter->id)
        ->assertSet('selectedEncounterId', $secondEncounter->id)
        ->assertSet('combatLog', []);
});

it('retreats from an encounter and returns to the target map without restoring health', function () {
    [$user,, $encounter, $livingEnemy] = createWorldMapCombatPanelContext();

    $hero = $user->game->hero;

    $hero->update([
        'current_health' => 42,
    ]);

    $component = Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $encounter->targetStage->target_id)
        ->call('selectEncounter', $encounter->id)
        ->call('startBattle')
        ->call('selectEnemy', $livingEnemy->id)
        ->set('combatLog', [
            [
                'message' => 'Hero attacks Grey Wolf for 12 damage.',
            ],
        ])
        ->call('retreat')
        ->assertSet('mapLevel', 'target')
        ->assertSet('isInCombat', false)
        ->assertSet('selectedEncounterId', null)
        ->assertSet('selectedEnemyId', null);

    $encounter->refresh();
    $livingEnemy->refresh();

    expect($encounter->status)->toBe('available')
        ->and($livingEnemy->status)->toBe('alive')
        ->and($livingEnemy->current_health)->toBe($livingEnemy->max_health)
        ->and($hero->fresh()->current_health)->toBe(42);
});

it('abandons an in-progress encounter when the world map is mounted', function () {
    [$user, $game] = createWorldMapTestContext();

    $target = createWorldMapTestTarget($game);

    $stage = $target->stages()->create([
        'name' => 'The Forest Entrance',
        'description' => 'The first stage.',
        'sort_order' => 0,
        'status' => 'available',
    ]);

    $encounter = $stage->encounters()->create([
        'name' => 'Forest Wolves',
        'description' => 'A pack of wolves.',
        'x' => 27,
        'y' => 64,
        'sort_order' => 0,
        'status' => 'in_progress',
    ]);

    $enemy = $encounter->enemies()->create([
        'enemy_key' => 'wolf',
        'name' => 'Grey Wolf',
        'level' => 2,
        'max_health' => 40,
        'current_health' => 25,
        'attack' => 8,
        'defense' => 3,
        'experience_reward' => 15,
        'gold_reward' => 5,
        'status' => 'alive',
        'sort_order' => 0,
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $target->id)
        ->call('selectEncounter', $encounter->id)
        ->assertSee('Forest Wolves')
        ->assertSee('Grey Wolf')
        ->assertSee('Start Battle')
        ->assertDontSee('This encounter is currently in progress.');

    expect($encounter->fresh()->status)->toBe('available')
        ->and($enemy->fresh()->current_health)->toBe(40)
        ->and($enemy->fresh()->status)->toBe('alive');
});

it('does not abandon an active encounter when returning to the world map', function () {
    [$user,, $encounter, $livingEnemy] = createWorldMapCombatPanelContext();

    $component = Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $encounter->targetStage->target_id)
        ->call('selectEncounter', $encounter->id)
        ->call('startBattle')
        ->assertSet('mapLevel', 'combat')
        ->assertSet('isInCombat', true);

    $livingEnemy->update([
        'current_health' => 17,
    ]);

    $component
        ->call('backToWorldMap')
        ->assertSet('mapLevel', 'combat')
        ->assertSet('isInCombat', true)
        ->assertSet('selectedTargetId', $encounter->targetStage->target_id)
        ->assertSet('selectedEncounterId', $encounter->id);

    $encounter->refresh();
    $livingEnemy->refresh();

    expect($encounter->status)->toBe('in_progress')
        ->and($livingEnemy->status)->toBe('alive')
        ->and($livingEnemy->current_health)->toBe(17);
});

it('does not abandon the current encounter when selecting another encounter during combat', function () {
    [$user,, $encounter, $livingEnemy] = createWorldMapCombatPanelContext();

    $secondEncounter = $encounter->targetStage->encounters()->create([
        'name' => 'Forest Ambush',
        'description' => 'A second encounter in the forest.',
        'x' => 45,
        'y' => 55,
        'sort_order' => 1,
        'status' => 'available',
    ]);

    $component = Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $encounter->targetStage->target_id)
        ->call('selectEncounter', $encounter->id)
        ->call('startBattle')
        ->assertSet('mapLevel', 'combat')
        ->assertSet('isInCombat', true)
        ->assertSet('selectedEncounterId', $encounter->id);

    $component
        ->call('selectEncounter', $secondEncounter->id)
        ->assertSet('mapLevel', 'combat')
        ->assertSet('isInCombat', true)
        ->assertSet('selectedEncounterId', $encounter->id);

    $encounter->refresh();
    $secondEncounter->refresh();
    $livingEnemy->refresh();

    expect($encounter->status)->toBe('in_progress')
        ->and($secondEncounter->status)->toBe('available')
        ->and($livingEnemy->status)->toBe('alive');
});

it('opens the encounter screen when an available encounter is selected', function () {
    [$user, $game] = createWorldMapTestContext();

    $target = createWorldMapTestTarget($game);

    $stage = $target->stages()->create([
        'name' => 'The Forest Entrance',
        'description' => 'The first stage.',
        'sort_order' => 0,
        'status' => 'available',
    ]);

    $encounter = $stage->encounters()->create([
        'name' => 'Forest Wolves',
        'description' => 'A pack of wolves.',
        'x' => 27,
        'y' => 64,
        'sort_order' => 0,
        'status' => 'available',
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $target->id)
        ->call('selectEncounter', $encounter->id)
        ->assertSet('mapLevel', 'encounter')
        ->assertSet('selectedEncounterId', $encounter->id)
        ->assertSee('Forest Wolves')
        ->assertSee('Start Battle')
        ->assertSee('Return to Map');
});

it('returns to the target map from the encounter screen', function () {
    [$user, $game] = createWorldMapTestContext();

    $target = createWorldMapTestTarget($game);

    $stage = $target->stages()->create([
        'name' => 'The Forest Entrance',
        'description' => 'The first stage.',
        'sort_order' => 0,
        'status' => 'available',
    ]);

    $encounter = $stage->encounters()->create([
        'name' => 'Forest Wolves',
        'description' => 'A pack of wolves.',
        'x' => 27,
        'y' => 64,
        'sort_order' => 0,
        'status' => 'available',
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $target->id)
        ->call('selectEncounter', $encounter->id)
        ->call('returnToTargetMap')
        ->assertSet('mapLevel', 'target')
        ->assertSet('selectedTargetId', $target->id)
        ->assertSet('selectedEncounterId', null)
        ->assertSet('isInCombat', false);
});

it('opens the combat screen when battle starts', function () {
    [$user, $game] = createWorldMapTestContext();

    $target = createWorldMapTestTarget($game);

    $stage = $target->stages()->create([
        'name' => 'The Forest Entrance',
        'description' => 'The first stage.',
        'sort_order' => 0,
        'status' => 'available',
    ]);

    $encounter = $stage->encounters()->create([
        'name' => 'Forest Wolves',
        'description' => 'A pack of wolves.',
        'x' => 27,
        'y' => 64,
        'sort_order' => 0,
        'status' => 'available',
    ]);

    $encounter->enemies()->create([
        'enemy_key' => 'wolf',
        'name' => 'Grey Wolf',
        'level' => 2,
        'max_health' => 40,
        'current_health' => 40,
        'attack' => 8,
        'defense' => 3,
        'experience_reward' => 15,
        'gold_reward' => 5,
        'status' => 'alive',
        'sort_order' => 0,
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $target->id)
        ->call('selectEncounter', $encounter->id)
        ->call('startBattle')
        ->assertSet('mapLevel', 'combat')
        ->assertSet('isInCombat', true)
        ->assertSee('Battle in Progress')
        ->assertSee('Grey Wolf')
        ->assertSee('Combat Log')
        ->assertSee('Retreat');
});

it('does not allow returning to the map during an active battle', function () {
    [$user, $game] = createWorldMapTestContext();

    $target = createWorldMapTestTarget($game);

    $stage = $target->stages()->create([
        'name' => 'The Forest Entrance',
        'description' => 'The first stage.',
        'sort_order' => 0,
        'status' => 'available',
    ]);

    $encounter = $stage->encounters()->create([
        'name' => 'Forest Wolves',
        'description' => 'A pack of wolves.',
        'x' => 27,
        'y' => 64,
        'sort_order' => 0,
        'status' => 'available',
    ]);

    $encounter->enemies()->create([
        'enemy_key' => 'wolf',
        'name' => 'Grey Wolf',
        'level' => 2,
        'max_health' => 40,
        'current_health' => 40,
        'attack' => 8,
        'defense' => 3,
        'experience_reward' => 15,
        'gold_reward' => 5,
        'status' => 'alive',
        'sort_order' => 0,
    ]);

    $component = Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $target->id)
        ->call('selectEncounter', $encounter->id)
        ->call('startBattle')
        ->call('backToWorldMap');

    $component
        ->assertSet('mapLevel', 'combat')
        ->assertSet('selectedTargetId', $target->id)
        ->assertSet('selectedEncounterId', $encounter->id)
        ->assertSet('isInCombat', true);

    expect($encounter->fresh()->status)->toBe('in_progress');
});

it('displays only regions belonging to the authenticated players game', function () {
    [$user, $game] = createWorldMapTestContext();

    createWorldMapTestRegion($game, [
        'name' => 'The Forsaken Coast',
        'slug' => 'forsaken-coast',
        'sort_order' => 0,
    ]);

    createWorldMapTestRegion($game, [
        'name' => 'The Cursed Highlands',
        'slug' => 'cursed-highlands',
        'sort_order' => 1,
    ]);

    $otherGame = Game::factory()->create();

    createWorldMapTestRegion($otherGame, [
        'name' => 'Forbidden Kingdom',
        'slug' => 'forbidden-kingdom',
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->assertSee('The Forsaken Coast')
        ->assertDontSee('Forbidden Kingdom')
        ->assertSet('regions', fn($regions) => count($regions) === 2);
});

it('displays regions in their configured order', function () {
    [$user, $game] = createWorldMapTestContext();

    createWorldMapTestRegion($game, [
        'name' => 'The Cursed Highlands',
        'slug' => 'cursed-highlands',
        'sort_order' => 1,
    ]);

    createWorldMapTestRegion($game, [
        'name' => 'The Forsaken Coast',
        'slug' => 'forsaken-coast',
        'sort_order' => 0,
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->assertSet('regions', fn($regions) => collect($regions)
            ->pluck('name')
            ->all() === [
                'The Forsaken Coast',
                'The Cursed Highlands',
            ]);
});

it('displays only targets belonging to the selected region', function () {
    [$user, $game] = createWorldMapTestContext();

    $forsakenCoast = createWorldMapTestRegion($game, [
        'name' => 'The Forsaken Coast',
        'slug' => 'forsaken-coast',
        'sort_order' => 0,
    ]);

    $drownedMarches = createWorldMapTestRegion($game, [
        'name' => 'The Drowned Marches',
        'slug' => 'drowned-marches',
        'sort_order' => 1,
    ]);

    createWorldMapTestRegionalTarget($game, $forsakenCoast, [
        'name' => 'Ruined Coast',
        'slug' => 'ruined-coast',
    ]);

    createWorldMapTestRegionalTarget($game, $drownedMarches, [
        'name' => 'Sunken Marsh',
        'slug' => 'sunken-marsh',
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterRegion', $forsakenCoast->id)
        ->assertSet('mapLevel', 'region')
        ->assertSet('selectedRegionId', $forsakenCoast->id)
        ->assertSee('Ruined Coast')
        ->assertDontSee('Sunken Marsh');
});

it('opens a region map when an existing region is selected', function () {
    [$user, $game] = createWorldMapTestContext();

    $region = createWorldMapTestRegion($game);

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterRegion', $region->id)
        ->assertSet('mapLevel', 'region')
        ->assertSet('selectedRegionId', $region->id);
});

it('does not display regional targets on the Eagle-Eye map', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->assertSet('mapLevel', 'world')
        ->assertSee('The Forsaken Coast')
        ->assertDontSee('Ruined Coast')
        ->assertDontSee('Bandit Fortress');
});

it('does not allow opening a target belonging to another region', function () {
    [$user, $game] = createWorldMapTestContext();

    $firstRegion = createWorldMapTestRegion($game);

    $secondRegion = createWorldMapTestRegion($game, [
        'name' => 'The Drowned Marches',
        'slug' => 'drowned-marches',
        'sort_order' => 1,
    ]);

    $target = createWorldMapTestRegionalTarget($game, $secondRegion, [
        'name' => 'Sunken Marsh',
        'slug' => 'sunken-marsh',
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterRegion', $firstRegion->id)
        ->call('enterLocation', $target->id)
        ->assertSet('mapLevel', 'region')
        ->assertSet('selectedRegionId', $firstRegion->id)
        ->assertSet('selectedTargetId', null);
});

it('returns to the world map and clears the selected region', function () {
    [$user, $game] = createWorldMapTestContext();

    $region = createWorldMapTestRegion($game);

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterRegion', $region->id)
        ->call('backToWorldMap')
        ->assertSet('mapLevel', 'world')
        ->assertSet('selectedRegionId', null);
});

it('does not allow opening another players region map', function () {
    [$user] = createWorldMapTestContext();

    $otherGame = Game::factory()->create();

    $otherRegion = createWorldMapTestRegion($otherGame);

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterRegion', $otherRegion->id)
        ->assertSet('mapLevel', 'world')
        ->assertSet('selectedRegionId', null);
});

it('displays the Coastal Passage on the Forsaken Coast region map', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    $region = $game->regions()
        ->where('slug', 'forsaken-coast')
        ->firstOrFail();

    $connection = $game->connections()
        ->whereHas('target', fn($query) => $query->where('slug', 'coastal-passage'))
        ->with('target')
        ->firstOrFail();

    expect($connection->target->slug)->toBe('coastal-passage');

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterRegion', $region->id)
        ->assertSee('Coastal Passage');
});

it('displays the Coastal Passage on the Drowned Marches region map', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    completeWorldMapConnection($game);

    $region = $game->regions()
        ->where('slug', 'drowned-marches')
        ->firstOrFail();

    $connection = $game->connections()
        ->whereHas('target', fn($query) => $query->where('slug', 'coastal-passage'))
        ->with('target')
        ->firstOrFail();

    expect($connection->target->slug)->toBe('coastal-passage');

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterRegion', $region->id)
        ->assertSee('Coastal Passage');
});

it('allows entering the Coastal Passage from the Forsaken Coast', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    $region = $game->regions()
        ->where('slug', 'forsaken-coast')
        ->firstOrFail();

    $connection = $game->connections()
        ->whereHas('target', fn($query) => $query->where('slug', 'coastal-passage'))
        ->with('target')
        ->firstOrFail();

    $component = Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterRegion', $region->id)
        ->call('enterConnection', $connection->id);

    $component
        ->assertSet('mapLevel', 'target')
        ->assertSet('selectedTargetId', $connection->target->id)
        ->assertSee('Coastal Passage');
});

it('allows entering the Coastal Passage from the Drowned Marches', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    completeWorldMapConnection($game);

    $region = $game->regions()
        ->where('slug', 'drowned-marches')
        ->firstOrFail();

    $connection = $game->connections()
        ->whereHas('target', fn($query) => $query->where('slug', 'coastal-passage'))
        ->with('target')
        ->firstOrFail();

    $component = Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterRegion', $region->id)
        ->call('enterConnection', $connection->id);

    $component
        ->assertSet('mapLevel', 'target')
        ->assertSet('selectedTargetId', $connection->target->id)
        ->assertSee('Coastal Passage');
});

it('allows returning to the Forsaken Coast from the Coastal Passage', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    $forsakenCoast = $game->regions()
        ->where('slug', 'forsaken-coast')
        ->firstOrFail();

    $connection = $game->connections()
        ->whereHas('target', fn($query) => $query->where('slug', 'coastal-passage'))
        ->with('target')
        ->firstOrFail();

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterRegion', $forsakenCoast->id)
        ->call('enterConnection', $connection->id)
        ->assertSet('mapLevel', 'target')
        ->call('exitConnection', $forsakenCoast->id)
        ->assertSet('mapLevel', 'region')
        ->assertSet('selectedRegionId', $forsakenCoast->id)
        ->assertSet('selectedTargetId', null);
});

it('does not allow entering the Drowned Marches from the Coastal Passage before completing its encounters', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    $forsakenCoast = $game->regions()
        ->where('slug', 'forsaken-coast')
        ->firstOrFail();

    $drownedMarches = $game->regions()
        ->where('slug', 'drowned-marches')
        ->firstOrFail();

    $connection = $game->connections()
        ->whereHas('target', fn($query) => $query->where('slug', 'coastal-passage'))
        ->with('target')
        ->firstOrFail();

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterRegion', $forsakenCoast->id)
        ->call('enterConnection', $connection->id)
        ->call('exitConnection', $drownedMarches->id)
        ->assertSet('mapLevel', 'target')
        ->assertSet('selectedRegionId', $forsakenCoast->id)
        ->assertSet('selectedTargetId', $connection->target->id);
});

it('allows entering the Drowned Marches after completing all Coastal Passage encounters', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    $forsakenCoast = $game->regions()
        ->where('slug', 'forsaken-coast')
        ->firstOrFail();

    $drownedMarches = $game->regions()
        ->where('slug', 'drowned-marches')
        ->firstOrFail();

    $connection = $game->connections()
        ->whereHas('target', fn($query) => $query->where('slug', 'coastal-passage'))
        ->with('target.stages.encounters')
        ->firstOrFail();

    foreach ($connection->target->stages as $stage) {
        $stage->encounters()->update([
            'status' => 'completed',
        ]);
    }

    $connection->target->update([
        'status' => 'completed',
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterRegion', $forsakenCoast->id)
        ->call('enterConnection', $connection->id)
        ->call('exitConnection', $drownedMarches->id)
        ->assertSet('mapLevel', 'region')
        ->assertSet('selectedRegionId', $drownedMarches->id)
        ->assertSet('selectedTargetId', null);
});

it('keeps the Drowned Marches exit unlocked after leaving and re-entering the Coastal Passage', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    $forsakenCoast = $game->regions()
        ->where('slug', 'forsaken-coast')
        ->firstOrFail();

    $drownedMarches = $game->regions()
        ->where('slug', 'drowned-marches')
        ->firstOrFail();

    $connection = $game->connections()
        ->whereHas('target', fn($query) => $query->where('slug', 'coastal-passage'))
        ->with('target.stages.encounters')
        ->firstOrFail();

    foreach ($connection->target->stages as $stage) {
        $stage->encounters()->update([
            'status' => 'completed',
        ]);
    }

    $connection->target->update([
        'status' => 'completed',
    ]);

    $component = Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterRegion', $forsakenCoast->id)
        ->call('enterConnection', $connection->id)
        ->call('exitConnection', $forsakenCoast->id)
        ->assertSet('mapLevel', 'region');

    $component
        ->call('enterConnection', $connection->id)
        ->assertSet('mapLevel', 'target')
        ->call('exitConnection', $drownedMarches->id)
        ->assertSet('mapLevel', 'region')
        ->assertSet('selectedRegionId', $drownedMarches->id);
});

it('does not allow entering another players Coastal Passage', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    [, $otherGame] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($otherGame);

    $region = $game->regions()
        ->where('slug', 'forsaken-coast')
        ->firstOrFail();

    $otherConnection = $otherGame->connections()
        ->whereHas('target', fn($query) => $query->where('slug', 'coastal-passage'))
        ->firstOrFail();

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterRegion', $region->id)
        ->call('enterConnection', $otherConnection->id)
        ->assertSet('mapLevel', 'region')
        ->assertSet('selectedRegionId', $region->id)
        ->assertSet('selectedTargetId', null);
});

it('allows returning to the Forsaken Coast from the Drowned Marches through the Coastal Passage', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    $forsakenCoast = $game->regions()
        ->where('slug', 'forsaken-coast')
        ->firstOrFail();

    $drownedMarches = $game->regions()
        ->where('slug', 'drowned-marches')
        ->firstOrFail();

    $connection = $game->connections()
        ->whereHas('target', fn($query) => $query->where('slug', 'coastal-passage'))
        ->with('target.stages.encounters')
        ->firstOrFail();

    foreach ($connection->target->stages as $stage) {
        $stage->encounters()->update([
            'status' => 'completed',
        ]);
    }

    $connection->target->update([
        'status' => 'completed',
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterRegion', $forsakenCoast->id)
        ->call('enterConnection', $connection->id)
        ->call('exitConnection', $drownedMarches->id)
        ->assertSet('selectedRegionId', $drownedMarches->id)
        ->call('enterConnection', $connection->id)
        ->assertSet('selectedTargetId', $connection->target->id)
        ->call('exitConnection', $forsakenCoast->id)
        ->assertSet('mapLevel', 'region')
        ->assertSet('selectedRegionId', $forsakenCoast->id)
        ->assertSet('selectedTargetId', null);
});

it('allows re-entering the Coastal Passage from the Drowned Marches after returning to the Forsaken Coast', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    $forsakenCoast = $game->regions()
        ->where('slug', 'forsaken-coast')
        ->firstOrFail();

    $drownedMarches = $game->regions()
        ->where('slug', 'drowned-marches')
        ->firstOrFail();

    $connection = $game->connections()
        ->whereHas('target', fn($query) => $query->where('slug', 'coastal-passage'))
        ->with('target.stages.encounters')
        ->firstOrFail();

    foreach ($connection->target->stages as $stage) {
        $stage->encounters()->update([
            'status' => 'completed',
        ]);
    }

    $connection->target->update([
        'status' => 'completed',
    ]);

    $component = Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterRegion', $forsakenCoast->id)
        ->call('enterConnection', $connection->id)
        ->call('exitConnection', $drownedMarches->id)
        ->call('enterConnection', $connection->id)
        ->call('exitConnection', $forsakenCoast->id)
        ->assertSet('selectedRegionId', $forsakenCoast->id);

    $component
        ->call('enterConnection', $connection->id)
        ->assertSet('mapLevel', 'target')
        ->assertSet('selectedTargetId', $connection->target->id);
});

it('uses the same Coastal Passage target when entering from either region', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    completeWorldMapConnection($game);

    $forsakenCoast = $game->regions()
        ->where('slug', 'forsaken-coast')
        ->firstOrFail();

    $drownedMarches = $game->regions()
        ->where('slug', 'drowned-marches')
        ->firstOrFail();

    $connection = $game->connections()
        ->whereHas('target', fn($query) => $query->where('slug', 'coastal-passage'))
        ->with('target')
        ->firstOrFail();

    $component = Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterRegion', $forsakenCoast->id)
        ->call('enterConnection', $connection->id)
        ->assertSet('selectedTargetId', $connection->target->id)
        ->call('exitConnection', $forsakenCoast->id)
        ->call('enterRegion', $drownedMarches->id)
        ->call('enterConnection', $connection->id)
        ->assertSet('selectedTargetId', $connection->target->id);

    expect($game->connections()->count())->toBe(5)
        ->and($game->targets()->where('slug', 'coastal-passage')->count())->toBe(1);
});

it('displays the correct positioned Bridge exits when entering from the Forsaken Coast', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    $forsakenCoast = $game->regions()
        ->where('slug', 'forsaken-coast')
        ->firstOrFail();

    $connection = $game->connections()
        ->whereHas('target', fn($query) => $query->where('slug', 'coastal-passage'))
        ->firstOrFail();

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterRegion', $forsakenCoast->id)
        ->call('enterConnection', $connection->id)
        ->assertSee('Return to')
        ->assertSee('The Forsaken Coast')
        ->assertSee('The Drowned Marches')
        ->assertSeeHtml('absolute inset-0 z-40 flex items-center justify-between')
        ->assertSeeHtml('pointer-events-none')
        ->assertSeeHtml('pointer-events-auto');
});

it('displays the correct positioned Bridge exits when entering from the Drowned Marches', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    completeWorldMapConnection($game);

    $forsakenCoast = $game->regions()
        ->where('slug', 'forsaken-coast')
        ->firstOrFail();

    $drownedMarches = $game->regions()
        ->where('slug', 'drowned-marches')
        ->firstOrFail();

    $connection = $game->connections()
        ->whereHas('target', fn($query) => $query->where('slug', 'coastal-passage'))
        ->firstOrFail();

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterRegion', $forsakenCoast->id)
        ->call('enterConnection', $connection->id)
        ->call('exitConnection', $drownedMarches->id)
        ->call('enterConnection', $connection->id)
        ->assertSee('Return to')
        ->assertSee('The Drowned Marches')
        ->assertSee('The Forsaken Coast')
        ->assertSeeHtml('absolute inset-0 z-40 flex items-center justify-between')
        ->assertSeeHtml('pointer-events-none')
        ->assertSeeHtml('pointer-events-auto');
});

it('allows returning to the Drowned Marches from the Coastal Passage after the bridge has been unlocked', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    completeWorldMapConnection($game);

    $drownedMarches = $game->regions()
        ->where('slug', 'drowned-marches')
        ->firstOrFail();

    $connection = $game->connections()
        ->whereHas('target', fn($query) => $query->where('slug', 'coastal-passage'))
        ->firstOrFail();

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterRegion', $drownedMarches->id)
        ->call('enterConnection', $connection->id)
        ->assertSet('mapLevel', 'target')
        ->call('exitConnection', $drownedMarches->id)
        ->assertSet('mapLevel', 'region')
        ->assertSet('selectedRegionId', $drownedMarches->id)
        ->assertSet('selectedTargetId', null);
});

it('unlocks only Coastal Raiders when entering the Coastal Passage for the first time', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    $connection = $game->connections()
        ->whereHas('target', fn($query) => $query->where('slug', 'coastal-passage'))
        ->with('target.stages.encounters')
        ->firstOrFail();

    $encounters = $connection->target->stages
        ->flatMap(fn($stage) => $stage->encounters)
        ->sortBy('sort_order')
        ->values();

    expect($encounters)->toHaveCount(2)
        ->and($encounters[0]->name)->toBe('Coastal Raiders')
        ->and($encounters[0]->status)->toBe('available')
        ->and($encounters[1]->name)->toBe('The Forgotten Watch')
        ->and($encounters[1]->status)->toBe('locked');
});

it('does not allow selecting The Forgotten Watch before defeating Coastal Raiders', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    $connection = $game->connections()
        ->whereHas('target', fn($query) => $query->where('slug', 'coastal-passage'))
        ->with('target.stages.encounters')
        ->firstOrFail();

    $encounters = $connection->target->stages
        ->flatMap(fn($stage) => $stage->encounters)
        ->sortBy('sort_order')
        ->values();

    $coastalRaiders = $encounters[0];
    $forgottenWatch = $encounters[1];

    $component = Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterRegion', $connection->from_region_id)
        ->call('enterConnection', $connection->id)
        ->call('selectEncounter', $forgottenWatch->id)
        ->assertSet('selectedEncounterId', null);

    $component
        ->call('selectEncounter', $coastalRaiders->id)
        ->assertSet('selectedEncounterId', $coastalRaiders->id);
});

it('unlocks the next Coastal Passage encounter after completing Coastal Raiders', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    $connection = $game->connections()
        ->whereHas('target', fn($query) => $query->where('slug', 'coastal-passage'))
        ->with('target.stages.encounters')
        ->firstOrFail();

    $encounters = $connection->target->stages
        ->flatMap(fn($stage) => $stage->encounters)
        ->sortBy('sort_order')
        ->values();

    $coastalRaiders = $encounters[0];
    $forgottenWatch = $encounters[1];

    $coastalRaiders->update([
        'status' => 'completed',
    ]);

    app(AdvanceWorldProgression::class)->execute($coastalRaiders);

    expect($forgottenWatch->fresh()->status)->toBe('available');
});

it('does not unlock the next Coastal Passage encounter while the current encounter is unfinished', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    $connection = $game->connections()
        ->whereHas('target', fn($query) => $query->where('slug', 'coastal-passage'))
        ->with('target.stages.encounters')
        ->firstOrFail();

    $encounters = $connection->target->stages
        ->flatMap(fn($stage) => $stage->encounters)
        ->sortBy('sort_order')
        ->values();

    $coastalRaiders = $encounters[0];
    $forgottenWatch = $encounters[1];

    app(AdvanceWorldProgression::class)->execute($coastalRaiders);

    expect($forgottenWatch->fresh()->status)->toBe('locked');
});

it('progresses through all stages and completes a target only after its final encounter', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    $target = $game->targets()
        ->where('slug', 'forgotten-forest')
        ->with('stages.encounters')
        ->firstOrFail();

    $stages = $target->stages
        ->sortBy('sort_order')
        ->values();

    expect($stages)->toHaveCount(3);

    // Initially, only the first stage and its first encounter are available.
    foreach ($stages as $stageIndex => $stage) {
        $stageEncounters = $stage->encounters
            ->sortBy('sort_order')
            ->values();

        expect($stageEncounters)->not->toBeEmpty();

        expect($stage->fresh()->status)->toBe(
            $stageIndex === 0 ? 'available' : 'locked',
        );

        foreach ($stageEncounters as $encounter) {
            expect($encounter->fresh()->status)->toBe(
                $stageIndex === 0 ? 'available' : 'locked',
            );
        }
    }

    foreach ($stages as $stageIndex => $stage) {
        $stageEncounters = $stage->encounters
            ->sortBy('sort_order')
            ->values();

        foreach ($stageEncounters as $encounterIndex => $encounter) {
            // Every encounter must become available before it can be completed.
            expect($encounter->fresh()->status)->toBe('available');

            if ($encounterIndex > 0) {
                $previousEncounter = $stageEncounters[$encounterIndex - 1];

                expect($previousEncounter->fresh()->status)->toBe('completed');
            }

            $encounter->update([
                'status' => 'completed',
            ]);

            app(AdvanceWorldProgression::class)->execute($encounter);

            $isLastEncounter = $encounterIndex === $stageEncounters->count() - 1;
            $isLastStage = $stageIndex === $stages->count() - 1;

            if (! $isLastEncounter) {
                expect($stageEncounters[$encounterIndex + 1]->fresh()->status)
                    ->toBe('available')
                    ->and($target->fresh()->status)->toBe('available');

                continue;
            }

            expect($stage->fresh()->status)->toBe('completed');

            if (! $isLastStage) {
                $nextStage = $stages[$stageIndex + 1];

                $nextStageEncounters = $nextStage->encounters
                    ->sortBy('sort_order')
                    ->values();

                expect($nextStage->fresh()->status)->toBe('available')
                    ->and($nextStageEncounters->first()->fresh()->status)->toBe('available')
                    ->and($nextStageEncounters->skip(1)->every(
                        fn(Encounter $encounter): bool =>
                        $encounter->fresh()->status === 'locked',
                    ))->toBeTrue()
                    ->and($target->fresh()->status)->toBe('available');
            } else {
                expect($target->fresh()->status)->toBe('completed');
            }
        }
    }
});

it('allows traveling from the Forsaken Coast to the Drowned Marches after completing the Coastal Passage progression', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    $forsakenCoast = $game->regions()
        ->where('slug', 'forsaken-coast')
        ->firstOrFail();

    $drownedMarches = $game->regions()
        ->where('slug', 'drowned-marches')
        ->firstOrFail();

    $connection = $game->connections()
        ->whereHas('target', fn($query) => $query->where('slug', 'coastal-passage'))
        ->with('target.stages.encounters')
        ->firstOrFail();

    $encounters = $connection->target->stages
        ->flatMap(fn($stage) => $stage->encounters)
        ->sortBy('sort_order')
        ->values();

    $firstEncounter = $encounters[0];
    $secondEncounter = $encounters[1];

    $firstEncounter->update([
        'status' => 'completed',
    ]);

    app(AdvanceWorldProgression::class)->execute($firstEncounter);

    expect($secondEncounter->fresh()->status)->toBe('available');

    $secondEncounter->update([
        'status' => 'completed',
    ]);

    app(AdvanceWorldProgression::class)->execute($secondEncounter);

    expect($connection->target->fresh()->status)->toBe('completed');

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterRegion', $forsakenCoast->id)
        ->call('enterConnection', $connection->id)
        ->call('exitConnection', $drownedMarches->id)
        ->assertSet('mapLevel', 'region')
        ->assertSet('selectedRegionId', $drownedMarches->id)
        ->assertSet('selectedTargetId', null);
});

it('allows traveling from the Drowned Marches to the Forsaken Coast after completing the Coastal Passage progression', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    $forsakenCoast = $game->regions()
        ->where('slug', 'forsaken-coast')
        ->firstOrFail();

    $drownedMarches = $game->regions()
        ->where('slug', 'drowned-marches')
        ->firstOrFail();

    $connection = $game->connections()
        ->whereHas('target', fn($query) => $query->where('slug', 'coastal-passage'))
        ->with('target.stages.encounters')
        ->firstOrFail();

    $encounters = $connection->target->stages
        ->flatMap(fn($stage) => $stage->encounters)
        ->sortBy('sort_order')
        ->values();

    $firstEncounter = $encounters[0];
    $secondEncounter = $encounters[1];

    $firstEncounter->update([
        'status' => 'completed',
    ]);

    app(AdvanceWorldProgression::class)->execute($firstEncounter);

    $secondEncounter->update([
        'status' => 'completed',
    ]);

    app(AdvanceWorldProgression::class)->execute($secondEncounter);

    expect($connection->target->fresh()->status)->toBe('completed');

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterRegion', $drownedMarches->id)
        ->call('enterConnection', $connection->id)
        ->call('exitConnection', $forsakenCoast->id)
        ->assertSet('mapLevel', 'region')
        ->assertSet('selectedRegionId', $forsakenCoast->id)
        ->assertSet('selectedTargetId', null);
});

it('unlocks the main target only after completing all regular targets in its region', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    $region = $game->regions()
        ->where('slug', 'forsaken-coast')
        ->firstOrFail();

    $regularTargets = $game->targets()
        ->where('region_id', $region->id)
        ->where('is_main', false)
        ->with('stages.encounters')
        ->orderBy('sort_order')
        ->get();

    $mainTarget = $game->targets()
        ->where('region_id', $region->id)
        ->where('is_main', true)
        ->firstOrFail();

    expect($regularTargets)->toHaveCount(4)
        ->and($mainTarget->status)->toBe('locked');

    foreach ($regularTargets as $index => $target) {
        $stages = $target->stages
            ->sortBy('sort_order')
            ->values();

        foreach ($stages as $stage) {
            $encounters = $stage->encounters
                ->sortBy('sort_order')
                ->values();

            foreach ($encounters as $encounter) {
                $encounter->update([
                    'status' => 'completed',
                ]);

                app(AdvanceWorldProgression::class)->execute($encounter);
            }
        }

        expect($target->fresh()->status)->toBe('completed');

        if ($index < 3) {
            expect($mainTarget->fresh()->status)->toBe('locked');
        }
    }

    $mainTarget->refresh()->load('stages.encounters');

    $firstStage = $mainTarget->stages
        ->sortBy('sort_order')
        ->first();

    $firstEncounter = $firstStage->encounters
        ->sortBy('sort_order')
        ->first();

    expect($mainTarget->status)->toBe('available')
        ->and($firstStage->status)->toBe('available')
        ->and($firstEncounter->status)->toBe('available');
});

it('unlocks Dragons Nest only after completing all regular targets in the Ashen Dominion', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    $region = $game->regions()
        ->where('slug', 'ashen-dominion')
        ->firstOrFail();

    $regularTargets = $game->targets()
        ->where('region_id', $region->id)
        ->where('is_main', false)
        ->with('stages.encounters')
        ->orderBy('sort_order')
        ->get();

    $mainTarget = $game->targets()
        ->where('region_id', $region->id)
        ->where('is_main', true)
        ->firstOrFail();

    expect($regularTargets)->toHaveCount(4)
        ->and($mainTarget->slug)->toBe('dragons-nest')
        ->and($mainTarget->status)->toBe('locked');

    foreach ($regularTargets as $index => $target) {
        $stages = $target->stages
            ->sortBy('sort_order')
            ->values();

        foreach ($stages as $stage) {
            $encounters = $stage->encounters
                ->sortBy('sort_order')
                ->values();

            foreach ($encounters as $encounter) {
                $encounter->update([
                    'status' => 'completed',
                ]);

                app(AdvanceWorldProgression::class)->execute($encounter);
            }
        }

        expect($target->fresh()->status)->toBe('completed');

        if ($index < 3) {
            expect($mainTarget->fresh()->status)->toBe('locked');
        }
    }

    $mainTarget->refresh()->load('stages.encounters');

    $firstStage = $mainTarget->stages
        ->sortBy('sort_order')
        ->first();

    $firstEncounter = $firstStage->encounters
        ->sortBy('sort_order')
        ->first();

    expect($mainTarget->status)->toBe('available')
        ->and($firstStage->status)->toBe('available')
        ->and($firstEncounter->status)->toBe('available');
});

it('preserves completed target progress when traveling between regions and returning', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    $forsakenCoast = $game->regions()
        ->where('slug', 'forsaken-coast')
        ->firstOrFail();

    $drownedMarches = $game->regions()
        ->where('slug', 'drowned-marches')
        ->firstOrFail();

    $target = $game->targets()
        ->where('region_id', $forsakenCoast->id)
        ->where('is_main', false)
        ->with('stages.encounters')
        ->orderBy('sort_order')
        ->firstOrFail();

    foreach ($target->stages->sortBy('sort_order') as $stage) {
        foreach ($stage->encounters->sortBy('sort_order') as $encounter) {
            $encounter->update([
                'status' => 'completed',
            ]);

            app(AdvanceWorldProgression::class)->execute($encounter);
        }
    }

    expect($target->fresh()->status)->toBe('completed');

    $connection = $game->connections()
        ->whereHas('target', fn($query) => $query->where('slug', 'coastal-passage'))
        ->with('target.stages.encounters')
        ->firstOrFail();

    foreach (
        $connection->target->stages
            ->flatMap(fn($stage) => $stage->encounters)
            ->sortBy('sort_order')
        as $encounter
    ) {
        $encounter->update([
            'status' => 'completed',
        ]);

        app(AdvanceWorldProgression::class)->execute($encounter);
    }

    expect($connection->target->fresh()->status)->toBe('completed');

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterRegion', $forsakenCoast->id)
        ->call('enterConnection', $connection->id)
        ->call('exitConnection', $drownedMarches->id)
        ->assertSet('mapLevel', 'region')
        ->assertSet('selectedRegionId', $drownedMarches->id)
        ->call('enterConnection', $connection->id)
        ->call('exitConnection', $forsakenCoast->id)
        ->assertSet('mapLevel', 'region')
        ->assertSet('selectedRegionId', $forsakenCoast->id);

    expect($target->fresh()->status)->toBe('completed')
        ->and($target->stages()->where('status', '!=', 'completed')->exists())->toBeFalse()
        ->and($target->stages()
            ->whereHas('encounters', fn($query) => $query->where('status', '!=', 'completed'))
            ->exists())->toBeFalse();
});

it('opens the Eagle-Eye map when entering the world map', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->assertSet('discoveredRegionIds', [$game->regions()->orderBy('sort_order')->first()->id])
        ->assertSet('mapLevel', 'world')
        ->assertSet('selectedRegionId', null)
        ->assertSee('The Forsaken Coast')
        ->assertDontSee('The Drowned Marches');
});

it('reveals and allows entering the Drowned Marches after completing the Coastal Passage', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    $drownedMarches = $game->regions()
        ->where('slug', 'drowned-marches')
        ->firstOrFail();

    completeWorldMapConnection($game);

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->assertSet('mapLevel', 'world')
        ->assertSee('The Forsaken Coast')
        ->assertSee('The Drowned Marches')
        ->call('enterRegion', $drownedMarches->id)
        ->assertSet('mapLevel', 'region')
        ->assertSet('selectedRegionId', $drownedMarches->id);
});

it('does not reveal a region when its connection target is still locked', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    $connection = $game->connections()
        ->whereHas('target', fn($query) => $query->where('slug', 'coastal-passage'))
        ->with('target.stages.encounters')
        ->firstOrFail();

    foreach ($connection->target->stages as $stage) {
        $stage->encounters()->update([
            'status' => 'completed',
        ]);
    }

    $connection->target->update([
        'status' => 'locked',
    ]);

    $drownedMarches = $game->regions()
        ->where('slug', 'drowned-marches')
        ->firstOrFail();

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->assertSet('discoveredRegionIds', [
            $game->regions()
                ->where('slug', 'forsaken-coast')
                ->value('id'),
        ])
        ->assertDontSee('The Drowned Marches')
        ->call('enterRegion', $drownedMarches->id)
        ->assertSet('mapLevel', 'world')
        ->assertSet('selectedRegionId', null);
});

it('does not allow entering an undiscovered region from the Eagle-Eye map', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    $drownedMarches = $game->regions()
        ->where('slug', 'drowned-marches')
        ->firstOrFail();

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterRegion', $drownedMarches->id)
        ->assertSet('mapLevel', 'world')
        ->assertSet('selectedRegionId', null);
});

it('displays every connection on both endpoint regions and opens the same target', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    $connections = $game->connections()
        ->with('fromRegion', 'toRegion', 'target.stages.encounters')
        ->get();

    foreach ($connections as $connection) {
        foreach ($connection->target->stages as $stage) {
            $stage->encounters()->update([
                'status' => 'completed',
            ]);
        }

        $connection->target->update([
            'status' => 'completed',
        ]);
    }

    $connections = $game->connections()
        ->with('fromRegion', 'toRegion', 'target')
        ->get();

    $component = Livewire::actingAs($user)
        ->test('pages::game.world-map');

    foreach ($connections as $connection) {
        $component
            ->call('enterRegion', $connection->from_region_id)
            ->assertSet('mapLevel', 'region')
            ->assertSee($connection->name)
            ->call('enterConnection', $connection->id)
            ->assertSet('mapLevel', 'target')
            ->assertSet('selectedTargetId', $connection->target_id)
            ->call('exitConnection', $connection->to_region_id)
            ->assertSet('mapLevel', 'region')
            ->assertSet('selectedRegionId', $connection->to_region_id)
            ->assertSee($connection->name)
            ->call('enterConnection', $connection->id)
            ->assertSet('mapLevel', 'target')
            ->assertSet('selectedTargetId', $connection->target_id);
    }
});

it('unlocks Ashen Gate only after all four outer main bosses are completed', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    $requiredBossSlugs = [
        'bandit-fortress',
        'ancient-dungeon',
        'crystal-caverns',
        'abandoned-mine',
    ];

    $bossTargets = Target::query()
        ->where('game_id', $game->id)
        ->whereIn('slug', $requiredBossSlugs)
        ->with('stages.encounters')
        ->get()
        ->keyBy('slug');

    $ashenGate = Target::query()
        ->where('game_id', $game->id)
        ->where('slug', 'ashen-gate')
        ->firstOrFail();

    expect($bossTargets)->toHaveCount(4)
        ->and($ashenGate->status)->toBe('locked');

    foreach (array_slice($requiredBossSlugs, 0, 3) as $slug) {
        $bossTargets[$slug]->update([
            'status' => 'completed',
        ]);
    }

    $lastBoss = $bossTargets['abandoned-mine'];

    foreach ($lastBoss->stages as $stage) {
        $stage->update([
            'status' => 'completed',
        ]);

        $stage->encounters()->update([
            'status' => 'completed',
        ]);
    }

    $lastBoss->update([
        'status' => 'available',
    ]);

    $lastStage = $lastBoss->stages
        ->sortBy('sort_order')
        ->last();

    $lastEncounter = $lastStage->encounters
        ->sortBy('sort_order')
        ->last();

    $lastEncounter->refresh();

    app(AdvanceWorldProgression::class)->execute($lastEncounter);

    $ashenGate->refresh();

    expect($ashenGate->status)->toBe('available');
});

it('unlocks Dragon Nest after completing the complete world progression', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    $component = Livewire::actingAs($user)
        ->test('pages::game.world-map');

    $regions = $game->regions()
        ->get()
        ->keyBy('slug');

    // Discover the four outer regions through their connections.

    completeWorldMapProgressionTarget($game, 'coastal-passage');
    completeWorldMapProgressionTarget($game, 'northern-trail');
    completeWorldMapProgressionTarget($game, 'sunken-crossing');
    completeWorldMapProgressionTarget($game, 'highland-pass');

    $component
        ->call('backToWorldMap')
        ->assertSet(
            'discoveredRegionIds',
            fn(array $ids): bool =>
            collect($regions)
                ->except('ashen-dominion')
                ->every(
                    fn($region): bool => in_array($region->id, $ids, true)
                )
                && ! in_array($regions['ashen-dominion']->id, $ids, true)
        );

    // Forsaken Coast.

    completeWorldMapProgressionTarget($game, 'ruined-coast');
    completeWorldMapProgressionTarget($game, 'shipwreck-cove');
    completeWorldMapProgressionTarget($game, 'smugglers-hideout');
    completeWorldMapProgressionTarget($game, 'blackwater-village');

    expect(
        $game->targets()->where('slug', 'bandit-fortress')->value('status')
    )->toBe('available');

    completeWorldMapProgressionTarget($game, 'bandit-fortress');

    // Drowned Marches.

    completeWorldMapProgressionTarget($game, 'sunken-marsh');
    completeWorldMapProgressionTarget($game, 'flooded-village');
    completeWorldMapProgressionTarget($game, 'mire-of-whispers');
    completeWorldMapProgressionTarget($game, 'drowned-cemetery');

    expect(
        $game->targets()->where('slug', 'ancient-dungeon')->value('status')
    )->toBe('available');

    completeWorldMapProgressionTarget($game, 'ancient-dungeon');

    // Hollowwood.

    completeWorldMapProgressionTarget($game, 'forgotten-forest');
    completeWorldMapProgressionTarget($game, 'spiders-hollow');
    completeWorldMapProgressionTarget($game, 'blighted-grove');
    completeWorldMapProgressionTarget($game, 'ancient-ruins');

    expect(
        $game->targets()->where('slug', 'crystal-caverns')->value('status')
    )->toBe('available');

    completeWorldMapProgressionTarget($game, 'crystal-caverns');

    // Cursed Highlands.

    completeWorldMapProgressionTarget($game, 'frostpeak-pass');
    completeWorldMapProgressionTarget($game, 'frozen-lake');
    completeWorldMapProgressionTarget($game, 'forsaken-outpost');
    completeWorldMapProgressionTarget($game, 'blackstone-quarry');

    expect(
        $game->targets()->where('slug', 'abandoned-mine')->value('status')
    )->toBe('available');

    completeWorldMapProgressionTarget($game, 'abandoned-mine');

    // Ashen Gate requires all four outer main bosses.

    expect(
        $game->targets()->where('slug', 'ashen-gate')->value('status')
    )->toBe('available');

    completeWorldMapProgressionTarget($game, 'ashen-gate');

    $component
        ->call('backToWorldMap')
        ->assertSet(
            'discoveredRegionIds',
            fn(array $ids): bool =>
            in_array($regions['ashen-dominion']->id, $ids, true)
        );

    // Ashen Dominion.

    completeWorldMapProgressionTarget($game, 'ashen-quarry');
    completeWorldMapProgressionTarget($game, 'ember-fields');
    completeWorldMapProgressionTarget($game, 'obsidian-ruins');
    completeWorldMapProgressionTarget($game, 'burning-citadel');

    expect(
        $game->targets()->where('slug', 'dragons-nest')->value('status')
    )->toBe('available');
});

it('keeps Ashen Gate locked until all four outer main bosses are completed', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    // Complete all four outer connections.

    completeWorldMapProgressionTarget($game, 'coastal-passage');
    completeWorldMapProgressionTarget($game, 'northern-trail');
    completeWorldMapProgressionTarget($game, 'sunken-crossing');
    completeWorldMapProgressionTarget($game, 'highland-pass');

    // Complete all regular targets required by Bandit Fortress.

    completeWorldMapProgressionTarget($game, 'ruined-coast');
    completeWorldMapProgressionTarget($game, 'shipwreck-cove');
    completeWorldMapProgressionTarget($game, 'smugglers-hideout');
    completeWorldMapProgressionTarget($game, 'blackwater-village');

    // Complete all regular targets required by Ancient Dungeon.

    completeWorldMapProgressionTarget($game, 'sunken-marsh');
    completeWorldMapProgressionTarget($game, 'flooded-village');
    completeWorldMapProgressionTarget($game, 'mire-of-whispers');
    completeWorldMapProgressionTarget($game, 'drowned-cemetery');

    // Complete all regular targets required by Crystal Caverns.

    completeWorldMapProgressionTarget($game, 'forgotten-forest');
    completeWorldMapProgressionTarget($game, 'spiders-hollow');
    completeWorldMapProgressionTarget($game, 'blighted-grove');
    completeWorldMapProgressionTarget($game, 'ancient-ruins');

    // Complete only three of the four outer main bosses.

    completeWorldMapProgressionTarget($game, 'bandit-fortress');
    completeWorldMapProgressionTarget($game, 'ancient-dungeon');
    completeWorldMapProgressionTarget($game, 'crystal-caverns');

    // Abandoned Mine must be available, but Ashen Gate must remain locked.

    // Complete all regular targets required by Abandoned Mine.

    completeWorldMapProgressionTarget($game, 'frostpeak-pass');
    completeWorldMapProgressionTarget($game, 'frozen-lake');
    completeWorldMapProgressionTarget($game, 'forsaken-outpost');
    completeWorldMapProgressionTarget($game, 'blackstone-quarry');

    expect(
        $game->targets()->where('slug', 'abandoned-mine')->value('status')
    )->toBe('available');

    expect(
        $game->targets()->where('slug', 'ashen-gate')->value('status')
    )->toBe('locked');

    // Reload the world map and verify Ashen Dominion remains undiscovered.

    $ashenDominionId = $game->regions()
        ->where('slug', 'ashen-dominion')
        ->value('id');

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->assertSet(
            'discoveredRegionIds',
            fn(array $ids): bool => ! in_array($ashenDominionId, $ids, true)
        );

    // Complete the fourth outer main boss.

    completeWorldMapProgressionTarget($game, 'abandoned-mine');

    expect(
        $game->targets()->where('slug', 'ashen-gate')->value('status')
    )->toBe('available');
});

it('allows returning through every completed connection from its destination region', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    $connections = $game->connections()
        ->with('target.stages.encounters')
        ->get();

    foreach ($connections as $connection) {
        foreach ($connection->target->stages as $stage) {
            $stage->encounters()->update([
                'status' => 'completed',
            ]);
        }

        $connection->target->update([
            'status' => 'completed',
        ]);
    }

    $component = Livewire::actingAs($user)
        ->test('pages::game.world-map');

    foreach ($connections as $connection) {
        $component
            ->call('enterRegion', $connection->to_region_id)
            ->assertSet('mapLevel', 'region')
            ->call('enterConnection', $connection->id)
            ->assertSet('mapLevel', 'target')
            ->assertSet('selectedTargetId', $connection->target_id)
            ->call('exitConnection', $connection->from_region_id)
            ->assertSet('mapLevel', 'region')
            ->assertSet('selectedRegionId', $connection->from_region_id);
    }
});

it('displays Ashen Gate unlock requirements on the world map while it is locked', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    completeWorldMapConnection($game);

    foreach (
        [
            'bandit-fortress',
            'ancient-dungeon',
            'crystal-caverns',
        ] as $slug
    ) {
        completeWorldMapProgressionTarget($game, $slug);
    }

    $ashenGate = Target::query()
        ->where('game_id', $game->id)
        ->where('slug', 'ashen-gate')
        ->firstOrFail();

    expect($ashenGate->fresh()->status)->toBe('locked');

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->assertSee('Ashen Gate')
        ->assertSee('Defeat all four regional bosses')
        ->assertSee('3/4');
});

it('notifies the player when a victory makes a quest ready to claim', function () {
    [$user, $game, $encounter, $livingEnemy, $defeatedEnemy] = createWorldMapCombatPanelContext();

    $defeatedEnemy->delete();

    $quest = $game->quests()->create([
        'name' => 'First Steps',
        'slug' => 'first-steps',
        'status' => 'active',
        'experience_reward' => 50,
        'gold_reward' => 25,
    ]);

    $quest->objectives()->create([
        'type' => 'complete_encounters',
        'required_quantity' => 1,
        'current_quantity' => 0,
    ]);

    $alreadyReadyQuest = $game->quests()->create([
        'name' => 'A Growing Threat',
        'slug' => 'a-growing-threat',
        'status' => 'ready',
        'experience_reward' => 75,
        'gold_reward' => 40,
    ]);

    $alreadyReadyQuest->objectives()->create([
        'type' => 'defeat_enemies',
        'required_quantity' => 10,
        'current_quantity' => 10,
    ]);

    $attackRoll = \Mockery::mock(AttackRoll::class);
    $attackRoll->shouldReceive('execute')->once()->andReturn(50);
    app()->instance(AttackRoll::class, $attackRoll);

    $determineAttackOutcome = \Mockery::mock(DetermineAttackOutcome::class);
    $determineAttackOutcome->shouldReceive('execute')
        ->once()
        ->andReturn(['outcome' => 'normal_hit']);
    app()->instance(DetermineAttackOutcome::class, $determineAttackOutcome);

    $calculateDamage = \Mockery::mock(CalculateDamage::class);
    $calculateDamage->shouldReceive('execute')->once()->andReturn(50);
    app()->instance(CalculateDamage::class, $calculateDamage);

    app()->instance(ApplyAttackOutcome::class, new ApplyAttackOutcome());

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $encounter->targetStage->target_id)
        ->call('selectEncounter', $encounter->id)
        ->call('startBattle')
        ->call('selectEnemy', $livingEnemy->id)
        ->call('attack')
        ->assertSet('combatOutcome', 'victory')
        ->assertSet('newlyReadyQuests', ['First Steps'])
        ->assertDispatched('quest-count-updated', count: 2)
        ->assertSet('isQuestReadyModalOpen', false)
        ->call('finishQuestReadySequence')
        ->assertSet('isQuestReadyModalOpen', true)
        ->assertSee('Quest Ready')
        ->assertSee('First Steps')
        ->assertDontSee('A Growing Threat');

    expect($quest->fresh()->status)->toBe('ready')
        ->and($quest->fresh()->objectives()->first()->current_quantity)->toBe(1)
        ->and($alreadyReadyQuest->fresh()->status)->toBe('ready');
});

it('levels up the hero when a victory makes a quest ready to claim', function () {
    [$user, $game, $encounter, $livingEnemy, $defeatedEnemy] = createWorldMapCombatPanelContext();

    $defeatedEnemy->delete();

    $game->hero()->update([
        'experience' => 85,
    ]);

    $quest = $game->quests()->create([
        'name' => 'First Steps',
        'slug' => 'first-steps',
        'status' => 'active',
        'experience_reward' => 50,
        'gold_reward' => 25,
    ]);

    $quest->objectives()->create([
        'type' => 'complete_encounters',
        'required_quantity' => 1,
        'current_quantity' => 0,
    ]);

    $attackRoll = \Mockery::mock(AttackRoll::class);
    $attackRoll->shouldReceive('execute')->once()->andReturn(50);
    app()->instance(AttackRoll::class, $attackRoll);

    $determineAttackOutcome = \Mockery::mock(DetermineAttackOutcome::class);
    $determineAttackOutcome->shouldReceive('execute')
        ->once()
        ->andReturn(['outcome' => 'normal_hit']);
    app()->instance(DetermineAttackOutcome::class, $determineAttackOutcome);

    $calculateDamage = \Mockery::mock(CalculateDamage::class);
    $calculateDamage->shouldReceive('execute')->once()->andReturn(50);
    app()->instance(CalculateDamage::class, $calculateDamage);

    app()->instance(ApplyAttackOutcome::class, new ApplyAttackOutcome());

    $component = Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $encounter->targetStage->target_id)
        ->call('selectEncounter', $encounter->id)
        ->call('startBattle')
        ->call('selectEnemy', $livingEnemy->id)
        ->call('attack')
        ->assertSet('combatOutcome', 'victory')
        ->assertSet('newlyReadyQuests', ['First Steps'])
        ->assertSet('isQuestReadyModalOpen', false);

    expect($game->hero()->first()->fresh()->level)->toBe(2)
        ->and($game->hero()->first()->fresh()->experience)->toBe(0)
        ->and($quest->fresh()->status)->toBe('ready');

    $component
        ->call('finishQuestReadySequence')
        ->assertSet('isQuestReadyModalOpen', true);
});

it('does not notify the player about quests that were already ready before the victory', function () {
    [$user, $game, $encounter, $livingEnemy, $defeatedEnemy] = createWorldMapCombatPanelContext();

    $defeatedEnemy->delete();

    $quest = $game->quests()->create([
        'name' => 'A Growing Threat',
        'slug' => 'a-growing-threat',
        'status' => 'ready',
        'experience_reward' => 75,
        'gold_reward' => 40,
    ]);

    $quest->objectives()->create([
        'type' => 'defeat_enemies',
        'required_quantity' => 10,
        'current_quantity' => 10,
    ]);

    $attackRoll = \Mockery::mock(AttackRoll::class);
    $attackRoll->shouldReceive('execute')->once()->andReturn(50);
    app()->instance(AttackRoll::class, $attackRoll);

    $determineAttackOutcome = \Mockery::mock(DetermineAttackOutcome::class);
    $determineAttackOutcome->shouldReceive('execute')
        ->once()
        ->andReturn(['outcome' => 'normal_hit']);
    app()->instance(DetermineAttackOutcome::class, $determineAttackOutcome);

    $calculateDamage = \Mockery::mock(CalculateDamage::class);
    $calculateDamage->shouldReceive('execute')->once()->andReturn(50);
    app()->instance(CalculateDamage::class, $calculateDamage);

    app()->instance(ApplyAttackOutcome::class, new ApplyAttackOutcome());

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $encounter->targetStage->target_id)
        ->call('selectEncounter', $encounter->id)
        ->call('startBattle')
        ->call('selectEnemy', $livingEnemy->id)
        ->call('attack')
        ->assertSet('combatOutcome', 'victory')
        ->assertDontSee('Quest Ready')
        ->assertDontSee('A Growing Threat');

    expect($quest->fresh()->status)->toBe('ready');
});

it('does not make quest progress or show a ready notification after defeat', function () {
    [$user, $game, $encounter, $livingEnemy, $defeatedEnemy] = createWorldMapCombatPanelContext();

    $defeatedEnemy->delete();

    $hero = $game->hero;
    $hero->update(['current_health' => 5]);

    $quest = $game->quests()->create([
        'name' => 'First Steps',
        'slug' => 'first-steps',
        'status' => 'active',
        'experience_reward' => 50,
        'gold_reward' => 25,
    ]);

    $objective = $quest->objectives()->create([
        'type' => 'complete_encounters',
        'required_quantity' => 1,
        'current_quantity' => 0,
    ]);

    $attackRoll = \Mockery::mock(AttackRoll::class);
    $attackRoll->shouldReceive('execute')->twice()->andReturn(50, 50);
    app()->instance(AttackRoll::class, $attackRoll);

    $determineAttackOutcome = \Mockery::mock(DetermineAttackOutcome::class);
    $determineAttackOutcome->shouldReceive('execute')
        ->twice()
        ->andReturn(['outcome' => 'normal_hit'], ['outcome' => 'normal_hit']);
    app()->instance(DetermineAttackOutcome::class, $determineAttackOutcome);

    $calculateDamage = \Mockery::mock(CalculateDamage::class);
    $calculateDamage->shouldReceive('execute')->twice()->andReturn(1, 10);
    app()->instance(CalculateDamage::class, $calculateDamage);

    app()->instance(ApplyAttackOutcome::class, new ApplyAttackOutcome());

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $encounter->targetStage->target_id)
        ->call('selectEncounter', $encounter->id)
        ->call('startBattle')
        ->call('selectEnemy', $livingEnemy->id)
        ->call('attack')
        ->assertSet('combatOutcome', 'defeat')
        ->assertDontSee('Quest Ready');

    expect($quest->fresh()->status)->toBe('active')
        ->and($objective->fresh()->current_quantity)->toBe(0);
});

it('does not make quest progress or show a ready notification after retreat', function () {
    [$user, $game, $encounter] = createWorldMapCombatPanelContext();

    $quest = $game->quests()->create([
        'name' => 'First Steps',
        'slug' => 'first-steps',
        'status' => 'active',
        'experience_reward' => 50,
        'gold_reward' => 25,
    ]);

    $objective = $quest->objectives()->create([
        'type' => 'complete_encounters',
        'required_quantity' => 1,
        'current_quantity' => 0,
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $encounter->targetStage->target_id)
        ->call('selectEncounter', $encounter->id)
        ->call('startBattle')
        ->call('retreat')
        ->assertDontSee('Quest Ready');

    expect($quest->fresh()->status)->toBe('active')
        ->and($objective->fresh()->current_quantity)->toBe(0);
});

it('opens the quest ready modal after the combat sequence finishes', function () {
    [$user, $game, $encounter, $livingEnemy, $defeatedEnemy] = createWorldMapCombatPanelContext();

    $defeatedEnemy->delete();

    $quest = $game->quests()->create([
        'name' => 'First Steps',
        'slug' => 'first-steps',
        'status' => 'active',
        'experience_reward' => 50,
        'gold_reward' => 25,
    ]);

    $quest->objectives()->create([
        'type' => 'complete_encounters',
        'required_quantity' => 1,
        'current_quantity' => 0,
    ]);

    $attackRoll = \Mockery::mock(AttackRoll::class);
    $attackRoll->shouldReceive('execute')->once()->andReturn(50);
    app()->instance(AttackRoll::class, $attackRoll);

    $determineAttackOutcome = \Mockery::mock(DetermineAttackOutcome::class);
    $determineAttackOutcome->shouldReceive('execute')
        ->once()
        ->andReturn(['outcome' => 'normal_hit']);
    app()->instance(DetermineAttackOutcome::class, $determineAttackOutcome);

    $calculateDamage = \Mockery::mock(CalculateDamage::class);
    $calculateDamage->shouldReceive('execute')->once()->andReturn(50);
    app()->instance(CalculateDamage::class, $calculateDamage);

    app()->instance(ApplyAttackOutcome::class, new ApplyAttackOutcome());

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $encounter->targetStage->target_id)
        ->call('selectEncounter', $encounter->id)
        ->call('startBattle')
        ->call('selectEnemy', $livingEnemy->id)
        ->call('attack')
        ->assertSet('combatOutcome', 'victory')
        ->assertSet('isQuestReadyModalOpen', false)
        ->assertSet('newlyReadyQuests', ['First Steps'])
        ->call('finishQuestReadySequence')
        ->assertSet('isQuestReadyModalOpen', true)
        ->assertSee('Quest Ready')
        ->assertSee('First Steps');
});

it('closes the quest ready modal when the player continues', function () {
    [$user, $game] = createWorldMapTestContext();

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->set('newlyReadyQuests', ['First Steps'])
        ->set('isQuestReadyModalOpen', true)
        ->call('closeQuestReadyModal')
        ->assertSet('isQuestReadyModalOpen', false);
});

it('does not open the quest ready modal when no new quest becomes ready', function () {
    [$user, $game, $encounter, $livingEnemy, $defeatedEnemy] = createWorldMapCombatPanelContext();

    $defeatedEnemy->delete();

    $attackRoll = \Mockery::mock(AttackRoll::class);
    $attackRoll->shouldReceive('execute')->once()->andReturn(50);
    app()->instance(AttackRoll::class, $attackRoll);

    $determineAttackOutcome = \Mockery::mock(DetermineAttackOutcome::class);
    $determineAttackOutcome->shouldReceive('execute')
        ->once()
        ->andReturn(['outcome' => 'normal_hit']);
    app()->instance(DetermineAttackOutcome::class, $determineAttackOutcome);

    $calculateDamage = \Mockery::mock(CalculateDamage::class);
    $calculateDamage->shouldReceive('execute')->once()->andReturn(50);
    app()->instance(CalculateDamage::class, $calculateDamage);

    app()->instance(ApplyAttackOutcome::class, new ApplyAttackOutcome());

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $encounter->targetStage->target_id)
        ->call('selectEncounter', $encounter->id)
        ->call('startBattle')
        ->call('selectEnemy', $livingEnemy->id)
        ->call('attack')
        ->assertSet('combatOutcome', 'victory')
        ->assertSet('newlyReadyQuests', [])
        ->assertSet('isQuestReadyModalOpen', false);
});

it('reveals Hollowwood when entering it through a completed connection from Cursed Highlands', function () {
    [$user, $game] = createWorldMapTestContext();

    app(GenerateGameWorld::class)->handle($game);

    $regions = $game->regions()->get()->keyBy('slug');

    // Discover Drowned Marches and Cursed Highlands.
    completeWorldMapProgressionTarget($game, 'coastal-passage');
    completeWorldMapProgressionTarget($game, 'sunken-crossing');

    // Complete Highland Pass, which connects Hollowwood and Cursed Highlands.
    completeWorldMapProgressionTarget($game, 'highland-pass');

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('backToWorldMap')
        ->assertSet(
            'discoveredRegionIds',
            fn(array $ids): bool =>
            in_array($regions['forsaken-coast']->id, $ids, true)
                && in_array($regions['drowned-marches']->id, $ids, true)
                && in_array($regions['cursed-highlands']->id, $ids, true)
                && in_array($regions['hollowwood']->id, $ids, true)
        );
});

it('displays equipment rewards on the victory screen', function () {
    [$user, $game, $encounter] = createWorldMapCombatPanelContext();

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->set('selectedEncounterId', $encounter->id)
        ->set('mapLevel', 'combat')
        ->set('combatRewards', [
            'experience' => 100,
            'gold' => 50,
            'equipment' => 'wardens-edge',
        ])
        ->set('combatOutcome', 'victory')
        ->assertSee('Battle Won')
        ->assertSee('Rewards Earned')
        ->assertSee('+100 XP')
        ->assertSee('+50 Gold')
        ->assertSee('images/equipment/wardens-edge.png')
        ->assertSee("Warden's Edge")
        ->assertSee('+4 Attack');
});
