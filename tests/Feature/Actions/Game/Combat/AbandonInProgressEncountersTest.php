<?php

use App\Actions\Game\Combat\AbandonInProgressEncounters;
use App\Models\Encounter;
use App\Models\EncounterEnemy;
use App\Models\Game;
use App\Models\Hero;
use App\Models\Target;
use App\Models\TargetStage;
use App\Models\User;

function createCombatTestEncounter(Game $game, string $status = 'in_progress'): Encounter
{
    $target = Target::factory()
        ->for($game)
        ->create();

    $stage = TargetStage::factory()
        ->for($target)
        ->create();

    return Encounter::factory()
        ->for($stage)
        ->create([
            'status' => $status,
        ]);
}

function createCombatTestEnemy(Encounter $encounter, array $attributes = []): EncounterEnemy
{
    $sortOrder = $encounter->enemies()->count();

    return EncounterEnemy::factory()
        ->for($encounter)
        ->create(array_merge([
            'max_health' => 100,
            'current_health' => 35,
            'status' => 'dead',
            'sort_order' => $sortOrder,
        ], $attributes));
}

it('resets all in-progress encounters and their enemies', function () {
    $game = Game::factory()
        ->for(User::factory())
        ->create();

    $firstEncounter = createCombatTestEncounter($game);
    $secondEncounter = createCombatTestEncounter($game);

    $firstEnemy = createCombatTestEnemy($firstEncounter);
    $secondEnemy = createCombatTestEnemy($firstEncounter, [
        'max_health' => 80,
        'current_health' => 20,
        'status' => 'alive',
    ]);

    $thirdEnemy = createCombatTestEnemy($secondEncounter, [
        'max_health' => 60,
        'current_health' => 10,
        'status' => 'dead',
    ]);

    app(AbandonInProgressEncounters::class)->execute($game);

    expect($firstEncounter->fresh()->status)->toBe('available')
        ->and($secondEncounter->fresh()->status)->toBe('available')
        ->and($firstEnemy->fresh()->current_health)->toBe(100)
        ->and($firstEnemy->fresh()->status)->toBe('alive')
        ->and($secondEnemy->fresh()->current_health)->toBe(80)
        ->and($secondEnemy->fresh()->status)->toBe('alive')
        ->and($thirdEnemy->fresh()->current_health)->toBe(60)
        ->and($thirdEnemy->fresh()->status)->toBe('alive');
});

it('does not modify encounters that are not in progress', function () {
    $game = Game::factory()
        ->for(User::factory())
        ->create();

    $completedEncounter = createCombatTestEncounter($game, 'completed');
    $availableEncounter = createCombatTestEncounter($game, 'available');
    $lockedEncounter = createCombatTestEncounter($game, 'locked');

    $completedEnemy = createCombatTestEnemy($completedEncounter);
    $availableEnemy = createCombatTestEnemy($availableEncounter);
    $lockedEnemy = createCombatTestEnemy($lockedEncounter);

    app(AbandonInProgressEncounters::class)->execute($game);

    expect($completedEncounter->fresh()->status)->toBe('completed')
        ->and($availableEncounter->fresh()->status)->toBe('available')
        ->and($lockedEncounter->fresh()->status)->toBe('locked')
        ->and($completedEnemy->fresh()->current_health)->toBe(35)
        ->and($completedEnemy->fresh()->status)->toBe('dead')
        ->and($availableEnemy->fresh()->current_health)->toBe(35)
        ->and($availableEnemy->fresh()->status)->toBe('dead')
        ->and($lockedEnemy->fresh()->current_health)->toBe(35)
        ->and($lockedEnemy->fresh()->status)->toBe('dead');
});

it('only abandons encounters belonging to the supplied game', function () {
    $game = Game::factory()
        ->for(User::factory())
        ->create();

    $anotherGame = Game::factory()
        ->for(User::factory())
        ->create();

    $gameEncounter = createCombatTestEncounter($game);
    $anotherGameEncounter = createCombatTestEncounter($anotherGame);

    $gameEnemy = createCombatTestEnemy($gameEncounter);
    $anotherGameEnemy = createCombatTestEnemy($anotherGameEncounter);

    app(AbandonInProgressEncounters::class)->execute($game);

    expect($gameEncounter->fresh()->status)->toBe('available')
        ->and($gameEnemy->fresh()->current_health)->toBe(100)
        ->and($gameEnemy->fresh()->status)->toBe('alive')
        ->and($anotherGameEncounter->fresh()->status)->toBe('in_progress')
        ->and($anotherGameEnemy->fresh()->current_health)->toBe(35)
        ->and($anotherGameEnemy->fresh()->status)->toBe('dead');
});

it('does not change the hero health when abandoning encounters', function () {
    $game = Game::factory()
        ->for(User::factory())
        ->create();

    $hero = $game->hero()->create([
        'name' => 'Aldric',
        'level' => 1,
        'current_health' => 42,
        'max_health' => 100,
        'attack' => 10,
        'defense' => 5,
        'experience' => 0,
        'gold' => 0,
    ]);

    createCombatTestEncounter($game);

    app(AbandonInProgressEncounters::class)->execute($game);

    expect($hero->fresh()->current_health)->toBe(42);
});

it('clears hero active effects when abandoning an in-progress encounter', function () {
    $game = Game::factory()->create();

    $hero = Hero::factory()->create([
        'game_id' => $game->id,
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'piercing_shot',
                    'type' => 'debuff',
                    'stat' => 'defense',
                    'amount' => 3,
                    'duration' => 2,
                    'source' => 'bandit-archer',
                ],
            ],
        ],
    ]);

    createCombatTestEncounter($game);

    app(AbandonInProgressEncounters::class)->execute($game);

    expect($hero->fresh()->ability_state)
        ->toBe([
            'cooldowns' => [],
            'active_effects' => [],
        ]);
});

it('resets enemy ability state when abandoning an in-progress encounter', function () {
    $game = Game::factory()->create();

    $encounter = createCombatTestEncounter($game);

    $enemy = createCombatTestEnemy($encounter, [
        'ability_state' => [
            'cooldowns' => [
                'piercing_shot' => 2,
            ],
            'active_effects' => [
                [
                    'key' => 'old_effect',
                    'type' => 'debuff',
                    'stat' => 'defense',
                    'amount' => 3,
                    'duration' => 2,
                    'source' => 'bandit-archer',
                ],
            ],
        ],
    ]);

    app(AbandonInProgressEncounters::class)->execute($game);

    expect($enemy->fresh()->ability_state)
        ->toBe([
            'cooldowns' => [],
            'active_effects' => [],
        ]);
});
