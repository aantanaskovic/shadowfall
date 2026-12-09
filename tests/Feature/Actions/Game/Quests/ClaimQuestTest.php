<?php

use App\Actions\Game\Quests\ClaimQuest;
use App\Models\Game;
use App\Models\Hero;
use App\Models\Quest;
use App\Models\QuestObjective;
use Illuminate\Support\Carbon;
use LogicException;

it('allows a ready quest to be claimed and grants its rewards', function () {
    $game = Game::factory()->create();

    $hero = Hero::factory()->create([
        'game_id' => $game->id,
        'level' => 1,
        'experience' => 20,
        'gold' => 100,
    ]);

    $quest = Quest::factory()->create([
        'game_id' => $game->id,
        'status' => 'ready',
        'experience_reward' => 50,
        'gold_reward' => 25,
    ]);

    QuestObjective::factory()->create([
        'quest_id' => $quest->id,
        'type' => 'reach_level',
        'required_quantity' => 1,
        'current_quantity' => 1,
    ]);

    app(ClaimQuest::class)->execute($quest);

    expect($quest->fresh()->status)->toBe('completed')
        ->and($quest->fresh()->claimed_at)->not->toBeNull()
        ->and($hero->fresh()->experience)->toBe(70)
        ->and($hero->fresh()->gold)->toBe(125);
});

it('does not allow an active quest to be claimed', function () {
    $game = Game::factory()->create();

    $hero = Hero::factory()->create([
        'game_id' => $game->id,
        'experience' => 20,
        'gold' => 100,
    ]);

    $quest = Quest::factory()->create([
        'game_id' => $game->id,
        'status' => 'active',
        'experience_reward' => 50,
        'gold_reward' => 25,
    ]);

    QuestObjective::factory()->create([
        'quest_id' => $quest->id,
        'type' => 'reach_level',
        'required_quantity' => 5,
        'current_quantity' => 2,
    ]);

    expect(fn() => app(ClaimQuest::class)->execute($quest))
        ->toThrow(LogicException::class);

    expect($quest->fresh()->status)->toBe('active')
        ->and($quest->fresh()->claimed_at)->toBeNull()
        ->and($hero->fresh()->experience)->toBe(20)
        ->and($hero->fresh()->gold)->toBe(100);
});

it('does not allow a completed quest to be claimed again', function () {
    $game = Game::factory()->create();

    $hero = Hero::factory()->create([
        'game_id' => $game->id,
        'experience' => 70,
        'gold' => 125,
    ]);

    $quest = Quest::factory()->create([
        'game_id' => $game->id,
        'status' => 'completed',
        'claimed_at' => now(),
        'experience_reward' => 50,
        'gold_reward' => 25,
    ]);

    expect(fn() => app(ClaimQuest::class)->execute($quest))
        ->toThrow(LogicException::class);

    expect($hero->fresh()->experience)->toBe(70)
        ->and($hero->fresh()->gold)->toBe(125);
});

it('does not allow a ready quest with incomplete objectives to be claimed', function () {
    $game = Game::factory()->create();

    $hero = Hero::factory()->create([
        'game_id' => $game->id,
        'experience' => 20,
        'gold' => 100,
    ]);

    $quest = Quest::factory()->create([
        'game_id' => $game->id,
        'status' => 'ready',
        'experience_reward' => 50,
        'gold_reward' => 25,
    ]);

    QuestObjective::factory()->create([
        'quest_id' => $quest->id,
        'type' => 'reach_level',
        'required_quantity' => 5,
        'current_quantity' => 2,
    ]);

    expect(fn() => app(ClaimQuest::class)->execute($quest))
        ->toThrow(LogicException::class);

    expect($quest->fresh()->status)->toBe('ready')
        ->and($quest->fresh()->claimed_at)->toBeNull()
        ->and($hero->fresh()->experience)->toBe(20)
        ->and($hero->fresh()->gold)->toBe(100);
});
