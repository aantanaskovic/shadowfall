<?php

use App\Models\Game;
use App\Models\Quest;
use App\Models\QuestObjective;

it('belongs to a game', function () {
    $game = Game::factory()->create();

    $quest = Quest::factory()
        ->for($game)
        ->create();

    expect($quest->game)
        ->toBeInstanceOf(Game::class)
        ->and($quest->game->is($game))->toBeTrue();
});

it('has many objectives ordered by sort order', function () {
    $quest = Quest::factory()->create();

    $secondObjective = QuestObjective::factory()
        ->for($quest)
        ->create(['sort_order' => 2]);

    $firstObjective = QuestObjective::factory()
        ->for($quest)
        ->create(['sort_order' => 1]);

    expect($quest->objectives)
        ->toHaveCount(2)
        ->and($quest->objectives->first()->is($firstObjective))->toBeTrue()
        ->and($quest->objectives->last()->is($secondObjective))->toBeTrue();
});

it('uses the expected default values', function () {
    $quest = Quest::factory()->create();

    expect($quest->status)->toBe('active')
        ->and($quest->difficulty)->toBe('normal')
        ->and($quest->experience_reward)->toBe(0)
        ->and($quest->gold_reward)->toBe(0)
        ->and($quest->claimed_at)->toBeNull();
});

it('deletes its objectives when deleted', function () {
    $quest = Quest::factory()->create();

    $objective = QuestObjective::factory()
        ->for($quest)
        ->create();

    $quest->delete();

    $this->assertDatabaseMissing('quest_objectives', [
        'id' => $objective->id,
    ]);
});

it('is deleted when its game is deleted', function () {
    $game = Game::factory()->create();

    $quest = Quest::factory()
        ->for($game)
        ->create();

    $game->delete();

    $this->assertDatabaseMissing('quests', [
        'id' => $quest->id,
    ]);
});
