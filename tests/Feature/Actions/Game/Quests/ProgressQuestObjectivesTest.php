<?php

use App\Actions\Game\Quests\ProgressQuestObjectives;
use App\Models\Encounter;
use App\Models\EncounterEnemy;
use App\Models\Game;
use App\Models\Hero;
use App\Models\Quest;
use App\Models\QuestObjective;
use App\Models\Target;
use App\Models\TargetStage;

function createQuestProgressEncounter(
    Game $game,
    string $status = 'completed',
    int $enemyCount = 0,
    string $enemyStatus = 'defeated',
): Encounter {
    $target = Target::factory()->create([
        'game_id' => $game->id,
    ]);

    $stage = TargetStage::factory()->create([
        'target_id' => $target->id,
    ]);

    $encounter = Encounter::factory()->create([
        'target_stage_id' => $stage->id,
        'status' => $status,
    ]);

    for ($i = 0; $i < $enemyCount; $i++) {
        EncounterEnemy::factory()->create([
            'encounter_id' => $encounter->id,
            'status' => $enemyStatus,
            'sort_order' => $i,
        ]);
    }

    return $encounter;
}

function createQuestProgressObjective(
    Game $game,
    string $type,
    int $requiredQuantity,
    int $currentQuantity = 0,
): QuestObjective {
    $quest = Quest::factory()->create([
        'game_id' => $game->id,
    ]);

    return QuestObjective::factory()->create([
        'quest_id' => $quest->id,
        'type' => $type,
        'required_quantity' => $requiredQuantity,
        'current_quantity' => $currentQuantity,
    ]);
}

it('updates complete encounters objectives from completed encounters', function () {
    $game = Game::factory()->create();

    createQuestProgressEncounter($game, 'completed');
    createQuestProgressEncounter($game, 'completed');
    createQuestProgressEncounter($game, 'available');

    $objective = createQuestProgressObjective(
        $game,
        'complete_encounters',
        5,
    );

    app(ProgressQuestObjectives::class)->execute($game);

    expect($objective->fresh()->current_quantity)->toBe(2);
});

it('updates defeat enemies objectives from completed encounters only', function () {
    $game = Game::factory()->create();

    createQuestProgressEncounter($game, 'completed', 3);
    createQuestProgressEncounter($game, 'available', 2, 'alive');

    $objective = createQuestProgressObjective(
        $game,
        'defeat_enemies',
        10,
    );

    app(ProgressQuestObjectives::class)->execute($game);

    expect($objective->fresh()->current_quantity)->toBe(3);
});

it('does not count defeated enemies from encounters that were not completed', function () {
    $game = Game::factory()->create();

    createQuestProgressEncounter($game, 'available', 3, 'defeated');

    $objective = createQuestProgressObjective(
        $game,
        'defeat_enemies',
        10,
    );

    app(ProgressQuestObjectives::class)->execute($game);

    expect($objective->fresh()->current_quantity)->toBe(0);
});

it('does not increase quest progress when called repeatedly', function () {
    $game = Game::factory()->create();

    createQuestProgressEncounter($game, 'completed', 3);

    $objective = createQuestProgressObjective(
        $game,
        'defeat_enemies',
        10,
    );

    $action = app(ProgressQuestObjectives::class);

    $action->execute($game);
    $action->execute($game);

    expect($objective->fresh()->current_quantity)->toBe(3);
});

it('does not allow quest objective progress to exceed its required quantity', function () {
    $game = Game::factory()->create();

    createQuestProgressEncounter($game, 'completed', 5);

    $objective = createQuestProgressObjective(
        $game,
        'defeat_enemies',
        3,
    );

    app(ProgressQuestObjectives::class)->execute($game);

    expect($objective->fresh()->current_quantity)->toBe(3);
});

it('does not include encounters from another game', function () {
    $game = Game::factory()->create();
    $anotherGame = Game::factory()->create();

    createQuestProgressEncounter($game, 'completed', 2);
    createQuestProgressEncounter($anotherGame, 'completed', 4);

    $objective = createQuestProgressObjective(
        $game,
        'defeat_enemies',
        10,
    );

    app(ProgressQuestObjectives::class)->execute($game);

    expect($objective->fresh()->current_quantity)->toBe(2);
});

it('updates reach level objectives from the hero current level', function () {
    $game = Game::factory()->create();

    Hero::factory()->create([
        'game_id' => $game->id,
        'level' => 6,
    ]);

    $objective = createQuestProgressObjective(
        $game,
        'reach_level',
        5,
    );

    app(ProgressQuestObjectives::class)->execute($game);

    expect($objective->fresh()->current_quantity)->toBe(5);
});

it('updates complete target objectives when their target is completed', function () {
    $game = Game::factory()->create();

    $target = Target::factory()->create([
        'game_id' => $game->id,
        'slug' => 'bandit-fortress',
        'status' => 'completed',
    ]);

    $objective = createQuestProgressObjective(
        $game,
        'complete_target',
        1,
    );

    $objective->update([
        'target_id' => $target->id,
        'target_key' => 'bandit-fortress',
    ]);

    app(ProgressQuestObjectives::class)->execute($game);

    expect($objective->fresh()->current_quantity)->toBe(1);
});

it('does not complete target objectives when their target is not completed', function () {
    $game = Game::factory()->create();

    $target = Target::factory()->create([
        'game_id' => $game->id,
        'slug' => 'bandit-fortress',
        'status' => 'unlocked',
    ]);

    $objective = createQuestProgressObjective(
        $game,
        'complete_target',
        1,
    );

    $objective->update([
        'target_id' => $target->id,
        'target_key' => 'bandit-fortress',
    ]);

    app(ProgressQuestObjectives::class)->execute($game);

    expect($objective->fresh()->current_quantity)->toBe(0);
});

it('updates discover region objectives when their connection target is completed', function () {
    $game = Game::factory()->create();

    Target::factory()->create([
        'game_id' => $game->id,
        'slug' => 'coastal-passage',
        'type' => 'connection',
        'status' => 'completed',
    ]);

    $objective = createQuestProgressObjective(
        $game,
        'discover_region',
        1,
    );

    $objective->update([
        'target_key' => 'coastal-passage',
    ]);

    app(ProgressQuestObjectives::class)->execute($game);

    expect($objective->fresh()->current_quantity)->toBe(1);
});

it('updates complete all targets objectives from completed targets', function () {
    $game = Game::factory()->create();

    Target::factory()
        ->count(30)
        ->create([
            'game_id' => $game->id,
            'status' => 'completed',
        ]);

    $objective = createQuestProgressObjective(
        $game,
        'complete_all_targets',
        30,
    );

    app(ProgressQuestObjectives::class)->execute($game);

    expect($objective->fresh()->current_quantity)->toBe(30);
});

it('marks a quest as ready when all its objectives are completed', function () {
    $game = Game::factory()->create();
    $hero = Hero::factory()->create([
        'game_id' => $game->id,
        'level' => 6,
        'gold' => 100,
        'experience' => 250,
    ]);

    $quest = Quest::factory()->create([
        'game_id' => $game->id,
        'status' => 'active',
    ]);

    QuestObjective::factory()->create([
        'quest_id' => $quest->id,
        'type' => 'reach_level',
        'required_quantity' => 5,
    ]);

    QuestObjective::factory()->create([
        'quest_id' => $quest->id,
        'type' => 'reach_level',
        'required_quantity' => 6,
    ]);

    app(ProgressQuestObjectives::class)
        ->execute($game);

    expect($quest->fresh()->status)->toBe('ready')
        ->and($quest->fresh()->objectives->every(
            fn($objective) => $objective->current_quantity === $objective->required_quantity
        ))->toBeTrue()
        ->and($hero->fresh()->gold)->toBe(100)
        ->and($hero->fresh()->experience)->toBe(250);
});

it('keeps a quest active when at least one objective is incomplete', function () {
    $game = Game::factory()->create();

    Hero::factory()->create([
        'game_id' => $game->id,
        'level' => 5,
    ]);

    $quest = Quest::factory()->create([
        'game_id' => $game->id,
        'status' => 'active',
    ]);

    QuestObjective::factory()->create([
        'quest_id' => $quest->id,
        'type' => 'reach_level',
        'required_quantity' => 5,
    ]);

    QuestObjective::factory()->create([
        'quest_id' => $quest->id,
        'type' => 'reach_level',
        'required_quantity' => 6,
    ]);

    app(ProgressQuestObjectives::class)
        ->execute($game);

    expect($quest->fresh()->status)->toBe('active');
});
