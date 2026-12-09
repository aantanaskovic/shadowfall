<?php

use App\Actions\Game\Combat\AttackRoll;
use App\Actions\Game\Combat\CalculateDamage;
use App\Actions\Game\Combat\DetermineAttackOutcome;
use App\Actions\Game\Combat\FightEncounter;
use App\Models\Encounter;
use App\Models\EncounterEnemy;
use App\Models\Game;
use App\Models\Hero;
use App\Models\Quest;
use App\Models\QuestObjective;
use App\Models\Target;
use App\Models\TargetStage;
use Mockery;

function mockEncounterCombat(
    array $damages,
    array $outcomes = [],
    ?int $attackCount = null,
): void {
    $attackCount ??= count($damages);

    $rolls = array_fill(0, $attackCount, 50);

    $outcomes = $outcomes ?: array_fill(
        0,
        $attackCount,
        [
            'outcome' => 'normal_hit',
            'damage_multiplier' => 1.0,
        ],
    );

    app()->instance(
        AttackRoll::class,
        Mockery::mock(AttackRoll::class)
            ->shouldReceive('execute')
            ->times($attackCount)
            ->andReturn(...$rolls)
            ->getMock(),
    );

    app()->instance(
        DetermineAttackOutcome::class,
        Mockery::mock(DetermineAttackOutcome::class)
            ->shouldReceive('execute')
            ->with(50)
            ->times($attackCount)
            ->andReturn(...$outcomes)
            ->getMock(),
    );

    app()->instance(
        CalculateDamage::class,
        Mockery::mock(CalculateDamage::class)
            ->shouldReceive('execute')
            ->times(count($damages))
            ->andReturn(...$damages)
            ->getMock(),
    );
}

function createEncounterCombatHero(array $attributes = []): Hero
{
    $game = Game::factory()->create();

    return $game->hero()->create(array_merge([
        'name' => 'Aldric',
        'level' => 1,
        'current_health' => 100,
        'max_health' => 100,
        'attack' => 20,
        'defense' => 5,
        'experience' => 0,
        'gold' => 0,
    ], $attributes));
}

function createCombatEncounterEnemy(
    Encounter $encounter,
    array $attributes = [],
): EncounterEnemy {
    return EncounterEnemy::factory()->create(array_merge([
        'encounter_id' => $encounter->id,
        'max_health' => 100,
        'current_health' => 100,
        'attack' => 10,
        'defense' => 5,
        'experience_reward' => 10,
        'gold_reward' => 5,
        'status' => 'alive',
    ], $attributes));
}

it('allows the hero to attack one selected enemy', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $target = createCombatEncounterEnemy($encounter, [
        'current_health' => 100,
        'max_health' => 100,
    ]);

    $other = createCombatEncounterEnemy($encounter, [
        'sort_order' => 1,
    ]);

    mockEncounterCombat([20, 10, 10]);

    $result = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    expect($result['outcome'])->toBe('ongoing')
        ->and($target->fresh()->current_health)->toBe(80)
        ->and($other->fresh()->current_health)->toBe(100)
        ->and($hero->fresh()->current_health)->toBe(80);
});

it('allows all surviving enemies to counterattack after the hero attacks', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $target = createCombatEncounterEnemy($encounter, [
        'current_health' => 10,
        'max_health' => 10,
    ]);

    createCombatEncounterEnemy($encounter, [
        'sort_order' => 1,
    ]);

    createCombatEncounterEnemy($encounter, [
        'sort_order' => 2,
    ]);

    mockEncounterCombat([10, 5, 7]);

    app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    expect($target->fresh()->status)->toBe('defeated')
        ->and($hero->fresh()->current_health)->toBe(88);
});

it('does not allow a defeated enemy to counterattack', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $target = createCombatEncounterEnemy($encounter, [
        'current_health' => 10,
        'max_health' => 10,
        'sort_order' => 0,
    ]);

    createCombatEncounterEnemy($encounter, [
        'sort_order' => 1,
    ]);

    mockEncounterCombat([10, 5]);

    $result = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    expect($target->fresh()->status)->toBe('defeated')
        ->and($target->fresh()->current_health)->toBe(0)
        ->and($hero->fresh()->current_health)->toBe(95)
        ->and($result['outcome'])->toBe('ongoing');
});

it('does not allow the hero to attack an enemy from another encounter', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $otherEncounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $enemy = createCombatEncounterEnemy($otherEncounter);

    expect(fn() => app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $enemy->id,
    ))->toThrow(LogicException::class);
});

it('does not allow the hero to attack an already defeated enemy', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $enemy = createCombatEncounterEnemy($encounter, [
        'current_health' => 0,
        'status' => 'defeated',
    ]);

    expect(fn() => app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $enemy->id,
    ))->toThrow(LogicException::class);
});

it('stops counterattacks when the hero is defeated', function () {
    $hero = createEncounterCombatHero([
        'current_health' => 5,
    ]);

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $target = createCombatEncounterEnemy($encounter, [
        'attack' => 10,
        'sort_order' => 0,
    ]);

    createCombatEncounterEnemy($encounter, [
        'attack' => 10,
        'sort_order' => 1,
    ]);

    mockEncounterCombat([1, 10]);

    $result = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    expect($result['outcome'])->toBe('defeat')
        ->and($hero->fresh()->current_health)->toBe(1)
        ->and($encounter->fresh()->status)->toBe('available');
});

it('completes the encounter when the hero defeats the last enemy', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $enemy = createCombatEncounterEnemy($encounter, [
        'current_health' => 10,
        'max_health' => 10,
        'experience_reward' => 50,
        'gold_reward' => 25,
    ]);

    mockEncounterCombat([10]);

    $result = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $enemy->id,
    );

    expect($result['outcome'])->toBe('victory')
        ->and($enemy->fresh()->status)->toBe('defeated')
        ->and($encounter->fresh()->status)->toBe('completed')
        ->and($hero->fresh()->experience)->toBe(50)
        ->and($hero->fresh()->gold)->toBe(25);
});

it('does not complete an encounter while other enemies are alive', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $target = createCombatEncounterEnemy($encounter, [
        'current_health' => 10,
        'max_health' => 10,
    ]);

    $remainingEnemy = createCombatEncounterEnemy($encounter, [
        'sort_order' => 1,
    ]);

    mockEncounterCombat([10, 5]);

    $result = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    expect($result['outcome'])->toBe('ongoing')
        ->and($encounter->fresh()->status)->toBe('in_progress')
        ->and($remainingEnemy->fresh()->status)->toBe('alive');
});

it('awards the combined rewards of all enemies only after victory', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $first = createCombatEncounterEnemy($encounter, [
        'current_health' => 10,
        'max_health' => 10,
        'experience_reward' => 30,
        'gold_reward' => 10,
        'sort_order' => 0,
    ]);

    $second = createCombatEncounterEnemy($encounter, [
        'current_health' => 10,
        'max_health' => 10,
        'experience_reward' => 50,
        'gold_reward' => 20,
        'sort_order' => 1,
    ]);

    mockEncounterCombat([10, 10]);

    app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $first->id,
    );

    expect($hero->fresh()->experience)->toBe(0)
        ->and($hero->fresh()->gold)->toBe(0);

    mockEncounterCombat([10]);

    app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $second->id,
    );

    expect($hero->fresh()->experience)->toBe(80)
        ->and($hero->fresh()->gold)->toBe(30)
        ->and($encounter->fresh()->status)->toBe('completed');
});

it('does not allow another attack after the encounter is completed', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'completed',
    ]);

    $enemy = createCombatEncounterEnemy($encounter, [
        'status' => 'defeated',
        'current_health' => 0,
    ]);

    expect(fn() => app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $enemy->id,
    ))->toThrow(LogicException::class);
});

it('executes health below passive abilities at the start of an enemy turn', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $target = createCombatEncounterEnemy($encounter, [
        'sort_order' => 0,
    ]);

    $enemy = createCombatEncounterEnemy($encounter, [
        'current_health' => 40,
        'max_health' => 100,
        'sort_order' => 1,
        'abilities' => [
            [
                'key' => 'battle_fury',
                'name' => 'Battle Fury',
                'type' => 'passive',
                'description' => 'Increases attack when health is low.',
                'effect' => 'buff',
                'parameters' => [
                    'stat' => 'attack',
                    'amount' => 5,
                ],
                'trigger' => [
                    'type' => 'health_below',
                    'percentage' => 50,
                ],
            ],
        ],
    ]);

    mockEncounterCombat([10, 5, 5]);

    app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    expect($enemy->fresh()->ability_state['active_effects'])
        ->toContain([
            'key' => 'battle_fury',
            'type' => 'stat_modifier',
            'stat' => 'attack',
            'amount' => 5,
            'duration' => null,
            'source' => $enemy->enemy_key,
            'trigger' => [
                'type' => 'health_below',
                'percentage' => 50,
            ],
        ]);
});

it('executes end of turn passive abilities after an enemy acts', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $target = createCombatEncounterEnemy($encounter, [
        'sort_order' => 0,
    ]);

    $enemy = createCombatEncounterEnemy($encounter, [
        'current_health' => 40,
        'max_health' => 100,
        'sort_order' => 1,
        'abilities' => [
            [
                'key' => 'regeneration',
                'name' => 'Regeneration',
                'type' => 'passive',
                'description' => 'Restores health at the end of each turn.',
                'effect' => 'heal',
                'parameters' => [
                    'amount' => 10,
                ],
                'trigger' => [
                    'type' => 'end_of_turn',
                ],
            ],
        ],
    ]);

    mockEncounterCombat([10, 5, 5]);

    app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    expect($enemy->fresh()->current_health)->toBe(50);
});

it('does not execute passive abilities for defeated enemies', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $target = createCombatEncounterEnemy($encounter, [
        'sort_order' => 0,
    ]);

    $defeatedEnemy = createCombatEncounterEnemy($encounter, [
        'current_health' => 0,
        'status' => 'defeated',
        'sort_order' => 1,
        'abilities' => [
            [
                'key' => 'regeneration',
                'name' => 'Regeneration',
                'type' => 'passive',
                'description' => 'Restores health at the end of each turn.',
                'effect' => 'heal',
                'parameters' => [
                    'amount' => 10,
                ],
                'trigger' => [
                    'type' => 'end_of_turn',
                ],
            ],
        ],
    ]);

    mockEncounterCombat([10, 5]);

    app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    expect($defeatedEnemy->fresh()->current_health)->toBe(0)
        ->and($defeatedEnemy->fresh()->ability_state['active_effects'])
        ->toBeEmpty();
});

it('processes damage over time on the hero after the hero attacks', function () {
    $hero = createEncounterCombatHero([
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'poison',
                    'type' => 'damage_over_time',
                    'amount' => 10,
                    'duration' => 2,
                    'source' => 'mire_witch',
                ],
            ],
        ],
    ]);

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $enemy = createCombatEncounterEnemy($encounter);

    mockEncounterCombat([0, 0], [
        [
            'outcome' => 'miss',
            'damage_multiplier' => 0.0,
        ],
        [
            'outcome' => 'miss',
            'damage_multiplier' => 0.0,
        ],
    ]);

    app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $enemy->id,
    );

    expect($hero->fresh()->current_health)->toBe(90)
        ->and($hero->fresh()->ability_state['active_effects'][0]['duration'])
        ->toBe(1);
});

it('processes damage over time on an enemy at the end of its turn', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $enemy = createCombatEncounterEnemy($encounter, [
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'poison',
                    'type' => 'damage_over_time',
                    'amount' => 10,
                    'duration' => 2,
                    'source' => 'mire_witch',
                ],
            ],
        ],
    ]);

    mockEncounterCombat([0, 0], [
        [
            'outcome' => 'miss',
            'damage_multiplier' => 0.0,
        ],
        [
            'outcome' => 'miss',
            'damage_multiplier' => 0.0,
        ],
    ]);

    app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $enemy->id,
    );

    expect($enemy->fresh()->current_health)->toBe(90)
        ->and($enemy->fresh()->ability_state['active_effects'][0]['duration'])
        ->toBe(1);
});

it('completes the encounter when damage over time defeats the last enemy', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $enemy = createCombatEncounterEnemy($encounter, [
        'current_health' => 5,
        'max_health' => 100,
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'poison',
                    'type' => 'damage_over_time',
                    'amount' => 10,
                    'duration' => 2,
                    'source' => 'mire_witch',
                ],
            ],
        ],
    ]);

    mockEncounterCombat([0, 0], [
        [
            'outcome' => 'miss',
            'damage_multiplier' => 0.0,
        ],
        [
            'outcome' => 'miss',
            'damage_multiplier' => 0.0,
        ],
    ]);

    $result = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $enemy->id,
    );

    expect($result['outcome'])->toBe('victory')
        ->and($enemy->fresh()->current_health)->toBe(0)
        ->and($enemy->fresh()->status)->toBe('defeated')
        ->and($encounter->fresh()->status)->toBe('completed');
});

it('stops enemy counterattacks when damage over time defeats the hero', function () {
    $hero = createEncounterCombatHero([
        'current_health' => 5,
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'poison',
                    'type' => 'damage_over_time',
                    'amount' => 10,
                    'duration' => 2,
                    'source' => 'mire_witch',
                ],
            ],
        ],
    ]);

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $enemy = createCombatEncounterEnemy($encounter);

    mockEncounterCombat([0], [
        [
            'outcome' => 'miss',
            'damage_multiplier' => 0.0,
        ],
    ]);

    $result = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $enemy->id,
    );

    expect($result['outcome'])->toBe('defeat')
        ->and($result['rounds'])->toHaveCount(2)
        ->and($result['rounds'][1]['type'])->toBe('effect_tick')
        ->and($result['rounds'][1]['target'])->toBe('hero')
        ->and($encounter->fresh()->status)->toBe('available');
});

it('clears the hero active effects after defeat', function () {
    $hero = createEncounterCombatHero([
        'current_health' => 5,
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'weakened',
                    'type' => 'debuff',
                    'stat' => 'defense',
                    'amount' => 2,
                    'duration' => 2,
                    'source' => 'enemy',
                ],
            ],
        ],
    ]);

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $enemy = createCombatEncounterEnemy($encounter);

    mockEncounterCombat([0, 10], [
        [
            'outcome' => 'miss',
            'damage_multiplier' => 0.0,
        ],
        [
            'outcome' => 'normal_hit',
            'damage_multiplier' => 1.0,
        ],
    ]);

    $result = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $enemy->id,
    );

    expect($result['outcome'])->toBe('defeat')
        ->and($hero->fresh()->ability_state['active_effects'])->toBeEmpty();
});

it('clears enemy active effects after defeat resets the encounter', function () {
    $hero = createEncounterCombatHero([
        'current_health' => 5,
    ]);

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $enemy = createCombatEncounterEnemy($encounter, [
        'ability_state' => [
            'cooldowns' => [
                'heavy_strike' => 3,
            ],
            'active_effects' => [
                [
                    'key' => 'poison',
                    'type' => 'damage_over_time',
                    'amount' => 10,
                    'duration' => 2,
                    'source' => 'mire_witch',
                ],
            ],
        ],
    ]);

    mockEncounterCombat([0, 10], [
        [
            'outcome' => 'miss',
            'damage_multiplier' => 0.0,
        ],
        [
            'outcome' => 'normal_hit',
            'damage_multiplier' => 1.0,
        ],
    ]);

    $result = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $enemy->id,
    );

    expect($result['outcome'])->toBe('defeat')
        ->and($enemy->fresh()->ability_state['active_effects'])->toBeEmpty()
        ->and($enemy->fresh()->ability_state['cooldowns'])->toBeEmpty()
        ->and($enemy->fresh()->current_health)->toBe(100)
        ->and($enemy->fresh()->status)->toBe('alive')
        ->and($encounter->fresh()->status)->toBe('available');
});

/*
|--------------------------------------------------------------------------
| Active enemy abilities
|--------------------------------------------------------------------------
*/

it('uses an available active ability instead of a normal enemy attack', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $target = createCombatEncounterEnemy($encounter, [
        'current_health' => 10,
        'max_health' => 10,
    ]);

    $enemy = createCombatEncounterEnemy($encounter, [
        'sort_order' => 1,
        'abilities' => [
            [
                'key' => 'heavy_strike',
                'name' => 'Heavy Strike',
                'type' => 'active',
                'description' => 'Deals heavy damage to the hero.',
                'effect' => 'damage',
                'parameters' => [
                    'multiplier' => 2,
                ],
                'trigger' => [
                    'type' => 'always',
                ],
                'priority' => 10,
                'chance' => 100,
                'cooldown' => 3,
            ],
        ],
    ]);

    // The hero defeats the first enemy. The second enemy uses its active ability.
    mockEncounterCombat(
        [10, 30],
        [
            [
                'outcome' => 'normal_hit',
                'damage_multiplier' => 1.0,
            ],
        ],
        1,
    );

    app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    expect($hero->fresh()->current_health)->toBe(70)
        ->and($enemy->fresh()->ability_state['cooldowns'])
        ->toHaveKey('heavy_strike', 3);
});

it('does not use an active ability while it is on cooldown', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $target = createCombatEncounterEnemy($encounter, [
        'current_health' => 10,
        'max_health' => 10,
    ]);

    $enemy = createCombatEncounterEnemy($encounter, [
        'sort_order' => 1,
        'abilities' => [
            [
                'key' => 'heavy_strike',
                'name' => 'Heavy Strike',
                'type' => 'active',
                'description' => 'Deals heavy damage to the hero.',
                'effect' => 'damage',
                'parameters' => [
                    'multiplier' => 2,
                ],
                'trigger' => [
                    'type' => 'always',
                ],
                'priority' => 10,
                'chance' => 100,
                'cooldown' => 3,
            ],
        ],
        'ability_state' => [
            'cooldowns' => [
                'heavy_strike' => 2,
            ],
            'active_effects' => [],
        ],
    ]);

    // The hero defeats the first enemy. The second enemy uses a normal attack.
    mockEncounterCombat(
        [10, 10],
        [
            [
                'outcome' => 'normal_hit',
                'damage_multiplier' => 1.0,
            ],
            [
                'outcome' => 'normal_hit',
                'damage_multiplier' => 1.0,
            ],
        ],
    );

    app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    expect($hero->fresh()->current_health)->toBe(90)
        ->and($enemy->fresh()->ability_state['cooldowns'])
        ->toBe([
            'heavy_strike' => 1,
        ]);
});

it('uses a higher priority active ability when multiple abilities are available', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $target = createCombatEncounterEnemy($encounter, [
        'current_health' => 10,
        'max_health' => 10,
    ]);

    $enemy = createCombatEncounterEnemy($encounter, [
        'sort_order' => 1,
        'abilities' => [
            [
                'key' => 'quick_strike',
                'name' => 'Quick Strike',
                'type' => 'active',
                'description' => 'Deals quick damage to the hero.',
                'effect' => 'damage',
                'parameters' => [
                    'multiplier' => 1,
                ],
                'trigger' => [
                    'type' => 'always',
                ],
                'priority' => 5,
                'chance' => 100,
                'cooldown' => 2,
            ],
            [
                'key' => 'heavy_strike',
                'name' => 'Heavy Strike',
                'type' => 'active',
                'description' => 'Deals heavy damage to the hero.',
                'effect' => 'damage',
                'parameters' => [
                    'multiplier' => 2,
                ],
                'trigger' => [
                    'type' => 'always',
                ],
                'priority' => 10,
                'chance' => 100,
                'cooldown' => 3,
            ],
        ],
    ]);

    // The hero defeats the first enemy. The second enemy selects the higher priority ability.
    mockEncounterCombat(
        [10, 30],
        [
            [
                'outcome' => 'normal_hit',
                'damage_multiplier' => 1.0,
            ],
        ],
        1,
    );

    app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    expect($hero->fresh()->current_health)->toBe(70)
        ->and($enemy->fresh()->ability_state['cooldowns'])
        ->toHaveKey('heavy_strike', 3)
        ->and($enemy->fresh()->ability_state['cooldowns'])
        ->not->toHaveKey('quick_strike');
});

it('uses a normal attack when the enemy has no active abilities', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $target = createCombatEncounterEnemy($encounter, [
        'current_health' => 10,
        'max_health' => 10,
    ]);

    $enemy = createCombatEncounterEnemy($encounter, [
        'sort_order' => 1,
        'abilities' => [],
    ]);

    // The hero defeats the first enemy. The second enemy uses a normal attack.
    mockEncounterCombat(
        [10, 10],
        [
            [
                'outcome' => 'normal_hit',
                'damage_multiplier' => 1.0,
            ],
            [
                'outcome' => 'normal_hit',
                'damage_multiplier' => 1.0,
            ],
        ],
    );

    app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    expect($hero->fresh()->current_health)->toBe(90)
        ->and($enemy->fresh()->ability_state['cooldowns'])->toBeEmpty();
});

it('decrements other ability cooldowns when an enemy uses an active ability', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $target = createCombatEncounterEnemy($encounter, [
        'current_health' => 10,
        'max_health' => 10,
    ]);

    $enemy = createCombatEncounterEnemy($encounter, [
        'sort_order' => 1,
        'abilities' => [
            [
                'key' => 'quick_strike',
                'name' => 'Quick Strike',
                'type' => 'active',
                'description' => 'Deals quick damage to the hero.',
                'effect' => 'damage',
                'parameters' => [
                    'multiplier' => 1,
                ],
                'trigger' => [
                    'type' => 'always',
                ],
                'priority' => 20,
                'chance' => 100,
                'cooldown' => 2,
            ],
            [
                'key' => 'heavy_strike',
                'name' => 'Heavy Strike',
                'type' => 'active',
                'description' => 'Deals heavy damage to the hero.',
                'effect' => 'damage',
                'parameters' => [
                    'multiplier' => 2,
                ],
                'trigger' => [
                    'type' => 'always',
                ],
                'priority' => 10,
                'chance' => 100,
                'cooldown' => 3,
            ],
        ],
        'ability_state' => [
            'cooldowns' => [
                'quick_strike' => 2,
            ],
            'active_effects' => [],
        ],
    ]);

    mockEncounterCombat(
        [10, 30],
        [
            [
                'outcome' => 'normal_hit',
                'damage_multiplier' => 1.0,
            ],
        ],
        1,
    );

    app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    expect($hero->fresh()->current_health)->toBe(70)
        ->and($enemy->fresh()->ability_state['cooldowns'])
        ->toBe([
            'quick_strike' => 1,
            'heavy_strike' => 3,
        ]);
});

it('uses a normal attack when an active ability chance roll fails', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $target = createCombatEncounterEnemy($encounter, [
        'current_health' => 10,
        'max_health' => 10,
    ]);

    $enemy = createCombatEncounterEnemy($encounter, [
        'sort_order' => 1,
        'abilities' => [
            [
                'key' => 'heavy_strike',
                'name' => 'Heavy Strike',
                'type' => 'active',
                'description' => 'Deals heavy damage to the hero.',
                'effect' => 'damage',
                'parameters' => [
                    'multiplier' => 2,
                ],
                'trigger' => [
                    'type' => 'always',
                ],
                'priority' => 10,
                'chance' => 0,
                'cooldown' => 3,
            ],
        ],
    ]);

    mockEncounterCombat(
        [10, 10],
        [
            [
                'outcome' => 'normal_hit',
                'damage_multiplier' => 1.0,
            ],
            [
                'outcome' => 'normal_hit',
                'damage_multiplier' => 1.0,
            ],
        ],
    );

    app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    expect($hero->fresh()->current_health)->toBe(90)
        ->and($enemy->fresh()->ability_state['cooldowns'])->toBeEmpty();
});

it('selects the next available ability when a higher priority ability chance roll fails', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $target = createCombatEncounterEnemy($encounter, [
        'current_health' => 10,
        'max_health' => 10,
    ]);

    $enemy = createCombatEncounterEnemy($encounter, [
        'sort_order' => 1,
        'abilities' => [
            [
                'key' => 'heavy_strike',
                'name' => 'Heavy Strike',
                'type' => 'active',
                'description' => 'Deals heavy damage to the hero.',
                'effect' => 'damage',
                'parameters' => [
                    'multiplier' => 2,
                ],
                'trigger' => [
                    'type' => 'always',
                ],
                'priority' => 20,
                'chance' => 0,
                'cooldown' => 3,
            ],
            [
                'key' => 'quick_strike',
                'name' => 'Quick Strike',
                'type' => 'active',
                'description' => 'Deals quick damage to the hero.',
                'effect' => 'damage',
                'parameters' => [
                    'multiplier' => 1,
                ],
                'trigger' => [
                    'type' => 'always',
                ],
                'priority' => 10,
                'chance' => 100,
                'cooldown' => 2,
            ],
        ],
    ]);

    mockEncounterCombat(
        [10, 20],
        [
            [
                'outcome' => 'normal_hit',
                'damage_multiplier' => 1.0,
            ],
        ],
        1,
    );

    app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    expect($hero->fresh()->current_health)->toBe(80)
        ->and($enemy->fresh()->ability_state['cooldowns'])
        ->toBe([
            'quick_strike' => 2,
        ]);
});

it('uses an active ability when the enemy health is below its trigger threshold', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $target = createCombatEncounterEnemy($encounter, [
        'current_health' => 10,
        'max_health' => 10,
    ]);

    $enemy = createCombatEncounterEnemy($encounter, [
        'current_health' => 40,
        'max_health' => 100,
        'sort_order' => 1,
        'abilities' => [
            [
                'key' => 'desperate_strike',
                'name' => 'Desperate Strike',
                'type' => 'active',
                'description' => 'Deals increased damage when health is low.',
                'effect' => 'damage',
                'parameters' => [
                    'multiplier' => 2,
                ],
                'trigger' => [
                    'type' => 'health_below',
                    'percentage' => 50,
                ],
                'priority' => 10,
                'chance' => 100,
                'cooldown' => 3,
            ],
        ],
    ]);

    mockEncounterCombat(
        [10, 30],
        [
            [
                'outcome' => 'normal_hit',
                'damage_multiplier' => 1.0,
            ],
        ],
        1,
    );

    app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    expect($hero->fresh()->current_health)->toBe(70)
        ->and($enemy->fresh()->ability_state['cooldowns'])
        ->toHaveKey('desperate_strike', 3);
});

it('does not use an active ability when its health trigger is not met', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $target = createCombatEncounterEnemy($encounter, [
        'current_health' => 10,
        'max_health' => 10,
    ]);

    $enemy = createCombatEncounterEnemy($encounter, [
        'current_health' => 60,
        'max_health' => 100,
        'sort_order' => 1,
        'abilities' => [
            [
                'key' => 'desperate_strike',
                'name' => 'Desperate Strike',
                'type' => 'active',
                'description' => 'Deals increased damage when health is low.',
                'effect' => 'damage',
                'parameters' => [
                    'multiplier' => 2,
                ],
                'trigger' => [
                    'type' => 'health_below',
                    'percentage' => 50,
                ],
                'priority' => 10,
                'chance' => 100,
                'cooldown' => 3,
            ],
        ],
    ]);

    mockEncounterCombat(
        [10, 10],
        [
            [
                'outcome' => 'normal_hit',
                'damage_multiplier' => 1.0,
            ],
            [
                'outcome' => 'normal_hit',
                'damage_multiplier' => 1.0,
            ],
        ],
    );

    app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    expect($hero->fresh()->current_health)->toBe(90)
        ->and($enemy->fresh()->ability_state['cooldowns'])->toBeEmpty();
});

it('applies an active ability debuff to the hero', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $target = createCombatEncounterEnemy($encounter, [
        'current_health' => 10,
        'max_health' => 10,
    ]);

    $enemy = createCombatEncounterEnemy($encounter, [
        'sort_order' => 1,
        'abilities' => [
            [
                'key' => 'weaken',
                'name' => 'Weaken',
                'type' => 'active',
                'description' => 'Reduces the hero defense.',
                'effect' => 'debuff',
                'parameters' => [
                    'stat' => 'defense',
                    'amount' => 5,
                    'duration' => 3,
                ],
                'trigger' => [
                    'type' => 'always',
                ],
                'priority' => 10,
                'chance' => 100,
                'cooldown' => 3,
            ],
        ],
    ]);

    mockEncounterCombat([10]);

    app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    expect($hero->fresh()->ability_state['active_effects'])
        ->toContain([
            'key' => 'weaken',
            'type' => 'debuff',
            'stat' => 'defense',
            'amount' => 5,
            'duration' => 3,
            'source' => $enemy->enemy_key,
        ]);
});

it('applies an active ability damage over time effect to the hero', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $target = createCombatEncounterEnemy($encounter, [
        'current_health' => 10,
        'max_health' => 10,
    ]);

    $enemy = createCombatEncounterEnemy($encounter, [
        'sort_order' => 1,
        'abilities' => [
            [
                'key' => 'poison_spit',
                'name' => 'Poison Spit',
                'type' => 'active',
                'description' => 'Poisons the hero.',
                'effect' => 'damage_over_time',
                'parameters' => [
                    'amount' => 10,
                    'duration' => 3,
                ],
                'trigger' => [
                    'type' => 'always',
                ],
                'priority' => 10,
                'chance' => 100,
                'cooldown' => 3,
            ],
        ],
    ]);

    mockEncounterCombat([10]);

    app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    expect($hero->fresh()->ability_state['active_effects'])
        ->toContain([
            'key' => 'poison_spit',
            'type' => 'damage_over_time',
            'amount' => 10,
            'duration' => 3,
            'source' => $enemy->enemy_key,
        ]);
});

it('heals an enemy when it uses an active healing ability', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $target = createCombatEncounterEnemy($encounter, [
        'current_health' => 10,
        'max_health' => 10,
    ]);

    $enemy = createCombatEncounterEnemy($encounter, [
        'current_health' => 40,
        'max_health' => 100,
        'sort_order' => 1,
        'abilities' => [
            [
                'key' => 'healing_touch',
                'name' => 'Healing Touch',
                'type' => 'active',
                'description' => 'Restores the enemy health.',
                'effect' => 'heal',
                'parameters' => [
                    'amount' => 10,
                ],
                'trigger' => [
                    'type' => 'always',
                ],
                'priority' => 10,
                'chance' => 100,
                'cooldown' => 3,
            ],
        ],
    ]);

    mockEncounterCombat([10]);

    app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    expect($enemy->fresh()->current_health)->toBe(50)
        ->and($enemy->fresh()->ability_state['cooldowns'])
        ->toHaveKey('healing_touch', 3);
});

it('skips the hero turns while stunned and resumes attacking after the stun expires', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $enemy = createCombatEncounterEnemy($encounter, [
        'enemy_key' => 'frostbound_knight',
        'current_health' => 100,
        'max_health' => 100,
        'attack' => 10,
        'abilities' => [
            [
                'key' => 'shield_bash',
                'name' => 'Shield Bash',
                'type' => 'active',
                'description' => 'Stuns the hero.',
                'effect' => 'control',
                'parameters' => [
                    'type' => 'stun',
                    'duration' => 2,
                ],
                'trigger' => [
                    'type' => 'always',
                ],
                'priority' => 10,
                'chance' => 100,
                'cooldown' => 3,
            ],
        ],
    ]);

    // First turn: hero attacks, then the enemy applies stun.
    mockEncounterCombat([10]);

    $firstTurn = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $enemy->id,
    );

    expect($firstTurn['rounds'])->toHaveCount(3)
        ->and($firstTurn['rounds'][0]['attacker'])->toBe('hero')
        ->and($firstTurn['rounds'][1]['outcome'])->toBe('ability')
        ->and($firstTurn['rounds'][2]['type'])->toBe('effect_applied')
        ->and($firstTurn['rounds'][2]['effect'])->toBe('control')
        ->and($hero->fresh()->ability_state['active_effects'][0]['duration'])
        ->toBe(2);

    // Second turn: the hero is stunned, but the enemy still attacks.
    mockEncounterCombat([5]);

    $secondTurn = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $enemy->id,
    );

    expect($secondTurn['rounds'])->toHaveCount(1)
        ->and($secondTurn['rounds'][0]['attacker'])->toBe('enemy')
        ->and($hero->fresh()->current_health)->toBe(95)
        ->and($hero->fresh()->ability_state['active_effects'][0]['duration'])
        ->toBe(1);

    // Third turn: the hero is still stunned for one more turn.
    mockEncounterCombat([5]);

    $thirdTurn = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $enemy->id,
    );

    expect($thirdTurn['rounds'])->toHaveCount(2)
        ->and($thirdTurn['rounds'][0]['type'])->toBe('effect_expired')
        ->and($thirdTurn['rounds'][0]['effect'])->toBe('control')
        ->and($thirdTurn['rounds'][0]['target'])->toBe('hero')
        ->and($thirdTurn['rounds'][1]['attacker'])->toBe('enemy')
        ->and($hero->fresh()->current_health)->toBe(90)
        ->and($hero->fresh()->ability_state['active_effects'])->toBe([]);

    // Fourth turn: the stun has expired, so the hero can attack again.
    mockEncounterCombat([10, 5]);

    $fourthTurn = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $enemy->id,
    );

    expect($fourthTurn['rounds'])->toHaveCount(2)
        ->and($fourthTurn['rounds'][0]['attacker'])->toBe('hero')
        ->and($fourthTurn['rounds'][1]['attacker'])->toBe('enemy')
        ->and($hero->fresh()->current_health)->toBe(85)
        ->and($enemy->fresh()->current_health)->toBe(80);
});

it('keeps ability cooldowns independent between multiple enemies', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $target = createCombatEncounterEnemy($encounter, [
        'current_health' => 10,
        'max_health' => 10,
        'sort_order' => 0,
    ]);

    $firstEnemy = createCombatEncounterEnemy($encounter, [
        'current_health' => 40,
        'max_health' => 100,
        'sort_order' => 1,
        'abilities' => [
            [
                'key' => 'healing_touch',
                'name' => 'Healing Touch',
                'type' => 'active',
                'description' => 'Restores health.',
                'effect' => 'heal',
                'parameters' => [
                    'amount' => 10,
                ],
                'trigger' => [
                    'type' => 'always',
                ],
                'priority' => 10,
                'chance' => 100,
                'cooldown' => 3,
            ],
        ],
        'ability_state' => [
            'cooldowns' => [
                'healing_touch' => 2,
            ],
            'active_effects' => [],
        ],
    ]);

    $secondEnemy = createCombatEncounterEnemy($encounter, [
        'current_health' => 40,
        'max_health' => 100,
        'sort_order' => 2,
        'abilities' => [
            [
                'key' => 'healing_touch',
                'name' => 'Healing Touch',
                'type' => 'active',
                'description' => 'Restores health.',
                'effect' => 'heal',
                'parameters' => [
                    'amount' => 10,
                ],
                'trigger' => [
                    'type' => 'always',
                ],
                'priority' => 10,
                'chance' => 100,
                'cooldown' => 3,
            ],
        ],
    ]);

    // The first enemy is on cooldown and attacks normally.
    // The second enemy uses its healing ability.
    mockEncounterCombat([10, 5]);

    app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    expect($firstEnemy->fresh()->ability_state['cooldowns'])
        ->toBe([
            'healing_touch' => 1,
        ])
        ->and($secondEnemy->fresh()->ability_state['cooldowns'])
        ->toBe([
            'healing_touch' => 3,
        ])
        ->and($firstEnemy->fresh()->current_health)->toBe(40)
        ->and($secondEnemy->fresh()->current_health)->toBe(50);
});

it('preserves active effects applied by multiple enemies independently', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $target = createCombatEncounterEnemy($encounter, [
        'current_health' => 10,
        'max_health' => 10,
        'sort_order' => 0,
    ]);

    $firstEnemy = createCombatEncounterEnemy($encounter, [
        'sort_order' => 1,
        'abilities' => [
            [
                'key' => 'weaken',
                'name' => 'Weaken',
                'type' => 'active',
                'description' => 'Reduces the hero attack.',
                'effect' => 'debuff',
                'parameters' => [
                    'stat' => 'attack',
                    'amount' => 5,
                    'duration' => 3,
                ],
                'trigger' => [
                    'type' => 'always',
                ],
                'priority' => 10,
                'chance' => 100,
                'cooldown' => 3,
            ],
        ],
    ]);

    $secondEnemy = createCombatEncounterEnemy($encounter, [
        'sort_order' => 2,
        'abilities' => [
            [
                'key' => 'cripple',
                'name' => 'Cripple',
                'type' => 'active',
                'description' => 'Reduces the hero defense.',
                'effect' => 'debuff',
                'parameters' => [
                    'stat' => 'defense',
                    'amount' => 7,
                    'duration' => 2,
                ],
                'trigger' => [
                    'type' => 'always',
                ],
                'priority' => 10,
                'chance' => 100,
                'cooldown' => 3,
            ],
        ],
    ]);

    mockEncounterCombat([10]);

    app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    $activeEffects = $hero->fresh()->ability_state['active_effects'];

    expect($activeEffects)
        ->toContain([
            'key' => 'weaken',
            'type' => 'debuff',
            'stat' => 'attack',
            'amount' => 5,
            'duration' => 3,
            'source' => $firstEnemy->enemy_key,
        ])
        ->toContain([
            'key' => 'cripple',
            'type' => 'debuff',
            'stat' => 'defense',
            'amount' => 7,
            'duration' => 2,
            'source' => $secondEnemy->enemy_key,
        ])
        ->and($firstEnemy->fresh()->ability_state['cooldowns'])
        ->toBe(['weaken' => 3])
        ->and($secondEnemy->fresh()->ability_state['cooldowns'])
        ->toBe(['cripple' => 3]);
});

it('keeps ability cooldowns isolated between enemies', function () {
    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $hero = Hero::factory()->create([
        'current_health' => 100,
        'max_health' => 100,
    ]);

    $target = EncounterEnemy::factory()->create([
        'encounter_id' => $encounter->id,
        'enemy_key' => 'target_enemy',
        'sort_order' => 0,
        'current_health' => 10,
        'max_health' => 10,
    ]);

    $firstEnemy = EncounterEnemy::factory()->create([
        'encounter_id' => $encounter->id,
        'enemy_key' => 'first_enemy',
        'sort_order' => 1,
        'current_health' => 40,
        'max_health' => 100,
        'abilities' => [
            [
                'key' => 'healing_touch',
                'name' => 'Healing Touch',
                'type' => 'active',
                'description' => 'Restores health.',
                'effect' => 'heal',
                'parameters' => ['amount' => 10],
                'trigger' => ['type' => 'always'],
                'priority' => 10,
                'chance' => 100,
                'cooldown' => 3,
            ],
        ],
        'ability_state' => [
            'cooldowns' => ['healing_touch' => 2],
            'active_effects' => [],
        ],
    ]);

    $secondEnemy = EncounterEnemy::factory()->create([
        'encounter_id' => $encounter->id,
        'enemy_key' => 'second_enemy',
        'sort_order' => 2,
        'current_health' => 40,
        'max_health' => 100,
        'abilities' => [
            [
                'key' => 'healing_touch',
                'name' => 'Healing Touch',
                'type' => 'active',
                'description' => 'Restores health.',
                'effect' => 'heal',
                'parameters' => ['amount' => 10],
                'trigger' => ['type' => 'always'],
                'priority' => 10,
                'chance' => 100,
                'cooldown' => 3,
            ],
        ],
    ]);

    mockEncounterCombat([10, 5]);

    $result = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    $firstEnemy->refresh();
    $secondEnemy->refresh();
    $hero->refresh();

    expect($result['outcome'])->toBe('ongoing')
        ->and($hero->current_health)->toBe(95)
        ->and($firstEnemy->ability_state['cooldowns']['healing_touch'])->toBe(1)
        ->and($secondEnemy->ability_state['cooldowns']['healing_touch'])->toBe(3)
        ->and($secondEnemy->current_health)->toBe(50);
});

it('preserves different active effects applied by multiple enemies in the same turn', function () {
    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $hero = Hero::factory()->create([
        'current_health' => 100,
        'max_health' => 100,
    ]);

    $target = EncounterEnemy::factory()->create([
        'encounter_id' => $encounter->id,
        'enemy_key' => 'target_enemy',
        'sort_order' => 0,
        'current_health' => 10,
        'max_health' => 10,
    ]);

    $firstEnemy = EncounterEnemy::factory()->create([
        'encounter_id' => $encounter->id,
        'enemy_key' => 'ash_wraith',
        'sort_order' => 1,
        'abilities' => [
            [
                'key' => 'weaken_attack',
                'name' => 'Weaken Attack',
                'type' => 'active',
                'description' => 'Reduces attack.',
                'effect' => 'debuff',
                'parameters' => [
                    'stat' => 'attack',
                    'amount' => 5,
                    'duration' => 3,
                ],
                'trigger' => ['type' => 'always'],
                'priority' => 10,
                'chance' => 100,
                'cooldown' => 3,
            ],
        ],
    ]);

    $secondEnemy = EncounterEnemy::factory()->create([
        'encounter_id' => $encounter->id,
        'enemy_key' => 'mire_witch',
        'sort_order' => 2,
        'abilities' => [
            [
                'key' => 'weaken_defense',
                'name' => 'Weaken Defense',
                'type' => 'active',
                'description' => 'Reduces defense.',
                'effect' => 'debuff',
                'parameters' => [
                    'stat' => 'defense',
                    'amount' => 4,
                    'duration' => 2,
                ],
                'trigger' => ['type' => 'always'],
                'priority' => 10,
                'chance' => 100,
                'cooldown' => 3,
            ],
        ],
    ]);

    mockEncounterCombat([10]);

    $result = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    $hero->refresh();
    $firstEnemy->refresh();
    $secondEnemy->refresh();

    $effects = collect($hero->ability_state['active_effects']);

    $attackDebuff = $effects->firstWhere('key', 'weaken_attack');
    $defenseDebuff = $effects->firstWhere('key', 'weaken_defense');

    expect($result['outcome'])->toBe('ongoing')
        ->and($effects)->toHaveCount(2)
        ->and($attackDebuff)->not->toBeNull()
        ->and($attackDebuff)->toMatchArray([
            'type' => 'debuff',
            'stat' => 'attack',
            'amount' => 5,
            'duration' => 3,
            'source' => 'ash_wraith',
        ])
        ->and($defenseDebuff)->not->toBeNull()
        ->and($defenseDebuff)->toMatchArray([
            'type' => 'debuff',
            'stat' => 'defense',
            'amount' => 4,
            'duration' => 2,
            'source' => 'mire_witch',
        ])
        ->and($firstEnemy->ability_state['cooldowns']['weaken_attack'])->toBe(3)
        ->and($secondEnemy->ability_state['cooldowns']['weaken_defense'])->toBe(3);
});

it('clears enemy cooldowns when the encounter is reset after defeat', function () {
    $hero = createEncounterCombatHero([
        'current_health' => 5,
    ]);

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $enemy = createCombatEncounterEnemy($encounter, [
        'sort_order' => 0,
        'ability_state' => [
            'cooldowns' => [
                'heavy_strike' => 3,
            ],
            'active_effects' => [
                [
                    'key' => 'burn',
                    'type' => 'damage_over_time',
                    'amount' => 2,
                    'duration' => 2,
                ],
            ],
        ],
    ]);

    mockEncounterCombat(
        [0, 10],
        [
            [
                'outcome' => 'miss',
                'damage_multiplier' => 0.0,
            ],
            [
                'outcome' => 'normal_hit',
                'damage_multiplier' => 1.0,
            ],
        ],
    );

    $result = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $enemy->id,
    );

    $enemy->refresh();

    expect($result['outcome'])->toBe('defeat')
        ->and($enemy->current_health)->toBe($enemy->max_health)
        ->and($enemy->status)->toBe('alive')
        ->and($enemy->ability_state['cooldowns'])->toBeEmpty()
        ->and($enemy->ability_state['active_effects'])->toBeEmpty()
        ->and($encounter->fresh()->status)->toBe('available');
});

it('resets the encounter when an enemy active ability defeats the hero', function () {
    $hero = createEncounterCombatHero([
        'current_health' => 5,
    ]);

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $firstEnemy = createCombatEncounterEnemy($encounter, [
        'sort_order' => 0,
        'current_health' => 10,
        'max_health' => 100,
        'abilities' => [],
    ]);

    $secondEnemy = createCombatEncounterEnemy($encounter, [
        'sort_order' => 1,
        'abilities' => [
            [
                'key' => 'heavy_strike',
                'name' => 'Heavy Strike',
                'type' => 'active',
                'description' => 'A powerful attack.',
                'effect' => 'damage',
                'parameters' => [
                    'multiplier' => 1.0,
                ],
                'trigger' => [
                    'type' => 'always',
                ],
                'priority' => 100,
                'chance' => 100,
                'cooldown' => 3,
            ],
        ],
    ]);

    $thirdEnemy = createCombatEncounterEnemy($encounter, [
        'sort_order' => 2,
        'abilities' => [
            [
                'key' => 'another_strike',
                'name' => 'Another Strike',
                'type' => 'active',
                'description' => 'Another powerful attack.',
                'effect' => 'damage',
                'parameters' => [
                    'multiplier' => 1.0,
                ],
                'trigger' => [
                    'type' => 'always',
                ],
                'priority' => 100,
                'chance' => 100,
                'cooldown' => 3,
            ],
        ],
    ]);

    mockEncounterCombat(
        [10, 10],
        [
            [
                'outcome' => 'normal_hit',
                'damage_multiplier' => 1.0,
            ],
        ],
        1,
    );

    $result = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $firstEnemy->id,
    );

    expect($result['outcome'])->toBe('defeat')
        ->and($encounter->fresh()->status)->toBe('available')
        ->and($firstEnemy->fresh()->current_health)->toBe(100)
        ->and($firstEnemy->fresh()->status)->toBe('alive')
        ->and($firstEnemy->fresh()->ability_state['cooldowns'])->toBeEmpty()
        ->and($firstEnemy->fresh()->ability_state['active_effects'])->toBeEmpty()
        ->and($secondEnemy->fresh()->current_health)->toBe(100)
        ->and($secondEnemy->fresh()->status)->toBe('alive')
        ->and($secondEnemy->fresh()->ability_state['cooldowns'])->toBeEmpty()
        ->and($secondEnemy->fresh()->ability_state['active_effects'])->toBeEmpty()
        ->and($thirdEnemy->fresh()->current_health)->toBe(100)
        ->and($thirdEnemy->fresh()->status)->toBe('alive')
        ->and($thirdEnemy->fresh()->ability_state['cooldowns'])->toBeEmpty()
        ->and($thirdEnemy->fresh()->ability_state['active_effects'])->toBeEmpty();
});

it('returns attack event types for normal hero and enemy attacks', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $enemy = createCombatEncounterEnemy($encounter);

    mockEncounterCombat([20, 10]);

    $result = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $enemy->id,
    );

    expect($result['rounds'])->toHaveCount(2)
        ->and($result['rounds'][0])->toMatchArray([
            'attacker' => 'hero',
            'enemy_id' => $enemy->id,
            'name' => $enemy->name,
            'type' => 'attack',
        ])
        ->and($result['rounds'][1])->toMatchArray([
            'attacker' => 'enemy',
            'enemy_id' => $enemy->id,
            'name' => $enemy->name,
            'type' => 'attack',
        ]);
});

it('returns an ability event type when an enemy uses an active ability', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $target = createCombatEncounterEnemy($encounter, [
        'enemy_key' => 'target_enemy',
        'sort_order' => 0,
        'current_health' => 10,
        'max_health' => 10,
    ]);

    $enemy = createCombatEncounterEnemy($encounter, [
        'enemy_key' => 'coastal_bandit',
        'sort_order' => 1,
        'abilities' => [
            [
                'key' => 'heavy_strike',
                'name' => 'Heavy Strike',
                'type' => 'active',
                'description' => 'A powerful strike.',
                'effect' => 'damage',
                'parameters' => [
                    'multiplier' => 1.5,
                ],
                'trigger' => [
                    'type' => 'always',
                ],
                'priority' => 10,
                'chance' => 100,
                'cooldown' => 3,
            ],
        ],
    ]);

    mockEncounterCombat(
        [20, 10],
        attackCount: 1,
    );

    $result = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    expect($result['rounds'])->toHaveCount(2)
        ->and($result['rounds'][1])->toMatchArray([
            'attacker' => 'enemy',
            'enemy_id' => $enemy->id,
            'name' => 'Heavy Strike',
            'outcome' => 'ability',
            'damage' => 10,
            'type' => 'ability',
        ]);
});

it('preserves existing combat event data when returning typed attack events', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $enemy = createCombatEncounterEnemy($encounter);

    mockEncounterCombat([20, 10]);

    $result = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $enemy->id,
    );

    expect($result['rounds'][0])->toHaveKeys([
        'attacker',
        'enemy_id',
        'name',
        'outcome',
        'damage',
        'type',
    ])
        ->and($result['rounds'][1])->toHaveKeys([
            'attacker',
            'enemy_id',
            'name',
            'outcome',
            'damage',
            'portrait',
            'type',
        ]);
});

it('logs an enemy passive healing ability during its turn', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $target = createCombatEncounterEnemy($encounter, [
        'enemy_key' => 'target_enemy',
        'name' => 'Target Enemy',
        'sort_order' => 0,
        'current_health' => 10,
        'max_health' => 10,
    ]);

    $enemy = createCombatEncounterEnemy($encounter, [
        'enemy_key' => 'bog_rotter',
        'name' => 'Bog Rotter',
        'sort_order' => 1,
        'current_health' => 40,
        'max_health' => 100,
        'abilities' => [
            [
                'key' => 'regeneration',
                'name' => 'Regeneration',
                'type' => 'passive',
                'description' => 'Restores health at the end of its turn.',
                'effect' => 'heal',
                'parameters' => [
                    'amount' => 10,
                ],
                'trigger' => [
                    'type' => 'end_of_turn',
                ],
            ],
        ],
    ]);

    mockEncounterCombat([10, 5]);

    $result = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    expect($enemy->fresh()->current_health)->toBe(50);

    $passiveEvents = array_values(array_filter(
        $result['rounds'],
        fn(array $round): bool => $round['type'] === 'passive',
    ));

    expect($passiveEvents)->toHaveCount(1)
        ->and($passiveEvents[0])->toMatchArray([
            'type' => 'passive',
            'attacker' => 'enemy',
            'enemy_id' => $enemy->id,
            'name' => 'Regeneration',
            'outcome' => 'passive',
            'damage' => 0,
            'heal' => 10,
        ]);
});

it('logs when an enemy applies a damage over time effect', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $target = createCombatEncounterEnemy($encounter, [
        'enemy_key' => 'target_enemy',
        'name' => 'Target Enemy',
        'sort_order' => 0,
        'current_health' => 10,
        'max_health' => 10,
    ]);

    $enemy = createCombatEncounterEnemy($encounter, [
        'enemy_key' => 'coastal_bandit',
        'name' => 'Coastal Bandit',
        'sort_order' => 1,
        'abilities' => [
            [
                'key' => 'serrated_cut',
                'name' => 'Serrated Cut',
                'type' => 'active',
                'description' => 'Inflicts damage over time.',
                'effect' => 'damage_over_time',
                'parameters' => [
                    'amount' => 3,
                    'duration' => 2,
                ],
                'trigger' => [
                    'type' => 'always',
                ],
                'priority' => 10,
                'chance' => 100,
                'cooldown' => 3,
            ],
        ],
    ]);

    mockEncounterCombat([20], attackCount: 1);

    $result = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    $effectEvents = array_values(array_filter(
        $result['rounds'],
        fn(array $round): bool => $round['type'] === 'effect_applied',
    ));

    expect($effectEvents)->toHaveCount(1)
        ->and($effectEvents[0])->toMatchArray([
            'type' => 'effect_applied',
            'attacker' => 'enemy',
            'enemy_id' => $enemy->id,
            'name' => 'Serrated Cut',
            'outcome' => 'effect_applied',
            'damage' => 0,
            'effect' => 'damage_over_time',
            'target' => 'hero',
            'amount' => 3,
            'duration' => 2,
        ]);
});

it('logs damage over time ticks applied to the hero', function () {
    $hero = createEncounterCombatHero();

    $hero->update([
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'serrated_cut',
                    'type' => 'damage_over_time',
                    'amount' => 3,
                    'duration' => 2,
                    'source' => 'coastal_bandit',
                ],
            ],
        ],
    ]);

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $enemy = createCombatEncounterEnemy($encounter, [
        'enemy_key' => 'coastal_bandit',
        'name' => 'Coastal Bandit',
        'current_health' => 100,
        'max_health' => 100,
    ]);

    mockEncounterCombat([20, 5], attackCount: 2);

    $result = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $enemy->id,
    );

    $effectEvents = array_values(array_filter(
        $result['rounds'],
        fn(array $round): bool => $round['type'] === 'effect_tick',
    ));

    expect($hero->fresh()->current_health)->toBe(92)
        ->and($effectEvents)->toHaveCount(1)
        ->and($effectEvents[0])->toMatchArray([
            'type' => 'effect_tick',
            'effect' => 'damage_over_time',
            'target' => 'hero',
            'damage' => 3,
            'source' => 'coastal_bandit',
        ]);
});

it('logs when a damage over time effect expires on the hero', function () {
    $hero = createEncounterCombatHero();

    $hero->update([
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'serrated_cut',
                    'type' => 'damage_over_time',
                    'amount' => 3,
                    'duration' => 1,
                    'source' => 'coastal_bandit',
                ],
            ],
        ],
    ]);

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $enemy = createCombatEncounterEnemy($encounter, [
        'enemy_key' => 'coastal_bandit',
        'name' => 'Coastal Bandit',
        'current_health' => 100,
        'max_health' => 100,
    ]);

    mockEncounterCombat([20, 5], attackCount: 2);

    $result = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $enemy->id,
    );

    $expiredEvents = array_values(array_filter(
        $result['rounds'],
        fn(array $round): bool => $round['type'] === 'effect_expired',
    ));

    expect($expiredEvents)->toHaveCount(1)
        ->and($expiredEvents[0])->toMatchArray([
            'type' => 'effect_expired',
            'attacker' => 'effect',
            'enemy_id' => null,
            'name' => 'serrated_cut',
            'outcome' => 'effect_expired',
            'damage' => 0,
            'effect' => 'damage_over_time',
            'target' => 'hero',
            'source' => 'coastal_bandit',
        ]);
});

it('updates quest progress after winning an encounter', function () {
    $hero = createEncounterCombatHero();

    $target = Target::factory()->create([
        'game_id' => $hero->game_id,
    ]);

    $stage = TargetStage::factory()->create([
        'target_id' => $target->id,
    ]);

    $encounter = Encounter::factory()->create([
        'target_stage_id' => $stage->id,
        'status' => 'in_progress',
    ]);

    $enemy = createCombatEncounterEnemy($encounter, [
        'max_health' => 1,
        'current_health' => 1,
    ]);

    $quest = Quest::factory()->create([
        'game_id' => $hero->game_id,
    ]);

    $encountersObjective = QuestObjective::factory()->create([
        'quest_id' => $quest->id,
        'type' => 'complete_encounters',
        'required_quantity' => 5,
    ]);

    $enemiesObjective = QuestObjective::factory()->create([
        'quest_id' => $quest->id,
        'type' => 'defeat_enemies',
        'required_quantity' => 10,
    ]);

    mockEncounterCombat([100]);

    $result = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $enemy->id,
    );

    expect($result['outcome'])->toBe('victory')
        ->and($encountersObjective->fresh()->current_quantity)->toBe(1)
        ->and($enemiesObjective->fresh()->current_quantity)->toBe(1);
});

it('returns boss equipment in victory rewards', function () {
    $hero = createEncounterCombatHero();

    $target = Target::factory()->create([
        'game_id' => $hero->game_id,
        'slug' => 'bandit-fortress',
        'status' => 'available',
    ]);

    $stage = TargetStage::factory()->create([
        'target_id' => $target->id,
    ]);

    $encounter = Encounter::factory()->create([
        'target_stage_id' => $stage->id,
        'status' => 'in_progress',
    ]);

    $enemy = createCombatEncounterEnemy($encounter, [
        'max_health' => 1,
        'current_health' => 1,
    ]);

    mockEncounterCombat([100]);

    $result = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $enemy->id,
    );

    expect($result['outcome'])->toBe('victory')
        ->and($result['rewards'])->toHaveKey('equipment', 'wardens-edge')
        ->and($hero->fresh()->equipped_weapon)->toBe('wardens-edge');
});

it('does not update quest progress after losing an encounter', function () {
    $hero = createEncounterCombatHero([
        'current_health' => 1,
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'test-stun',
                    'type' => 'control',
                    'control_type' => 'stun',
                    'duration' => 2,
                    'source' => 'test',
                ],
            ],
        ],
    ]);

    $target = Target::factory()->create([
        'game_id' => $hero->game_id,
    ]);

    $stage = TargetStage::factory()->create([
        'target_id' => $target->id,
    ]);

    $encounter = Encounter::factory()->create([
        'target_stage_id' => $stage->id,
        'status' => 'in_progress',
    ]);

    $enemy = createCombatEncounterEnemy($encounter);

    $quest = Quest::factory()->create([
        'game_id' => $hero->game_id,
    ]);

    $encountersObjective = QuestObjective::factory()->create([
        'quest_id' => $quest->id,
        'type' => 'complete_encounters',
        'required_quantity' => 5,
    ]);

    $enemiesObjective = QuestObjective::factory()->create([
        'quest_id' => $quest->id,
        'type' => 'defeat_enemies',
        'required_quantity' => 10,
    ]);

    mockEncounterCombat([100], [], 1);

    $result = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $enemy->id,
    );

    expect($result['outcome'])->toBe('defeat')
        ->and($encountersObjective->fresh()->current_quantity)->toBe(0)
        ->and($enemiesObjective->fresh()->current_quantity)->toBe(0);
});

it('increases hero damage by 20 percent when using Dreadfang sword', function () {
    $hero = createEncounterCombatHero([
        'equipped_weapon' => 'dreadfang',
    ]);

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $enemy = createCombatEncounterEnemy($encounter);

    mockEncounterCombat([20, 10]);

    $result = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $enemy->id,
    );

    expect($result['rounds'][0]['damage'])->toBe(24)
        ->and($enemy->fresh()->current_health)->toBe(76)
        ->and($result['rounds'][1]['damage'])->toBe(10)
        ->and($hero->fresh()->current_health)->toBe(90);
});

it('increases hero damage by 50 percent when using Soulreaper sword', function () {
    $hero = createEncounterCombatHero([
        'equipped_weapon' => 'soulreaper',
    ]);

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $enemy = createCombatEncounterEnemy($encounter);

    mockEncounterCombat([20, 10]);

    $result = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $enemy->id,
    );

    expect($result['rounds'][0]['damage'])->toBe(30)
        ->and($enemy->fresh()->current_health)->toBe(70)
        ->and($result['rounds'][1]['damage'])->toBe(10)
        ->and($hero->fresh()->current_health)->toBe(90);
});

it('does not increase hero damage when using Iron Sword', function () {
    $hero = createEncounterCombatHero([
        'equipped_weapon' => 'iron-sword',
    ]);

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $enemy = createCombatEncounterEnemy($encounter);

    mockEncounterCombat([20, 10]);

    $result = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $enemy->id,
    );

    expect($result['rounds'][0]['damage'])->toBe(20)
        ->and($enemy->fresh()->current_health)->toBe(80);
});

it('does not increase hero damage when using Wardens Edge sword', function () {
    $hero = createEncounterCombatHero([
        'equipped_weapon' => 'wardens-edge',
    ]);

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $enemy = createCombatEncounterEnemy($encounter);

    mockEncounterCombat([20, 10]);

    $result = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $enemy->id,
    );

    expect($result['rounds'][0]['damage'])->toBe(20)
        ->and($enemy->fresh()->current_health)->toBe(80);
});

it('respects the cooldown of an enemy passive healing ability across turns', function () {
    $hero = createEncounterCombatHero();

    $encounter = Encounter::factory()->create([
        'status' => 'in_progress',
    ]);

    $target = createCombatEncounterEnemy($encounter, [
        'current_health' => 100,
        'max_health' => 100,
        'sort_order' => 0,
    ]);

    $enemy = createCombatEncounterEnemy($encounter, [
        'enemy_key' => 'saltwater_horror',
        'current_health' => 40,
        'max_health' => 100,
        'sort_order' => 1,
        'abilities' => [[
            'key' => 'regenerative_flesh',
            'name' => 'Regenerative Flesh',
            'type' => 'passive',
            'description' => 'Regenerates its flesh.',
            'effect' => 'heal',
            'parameters' => [
                'amount' => 6,
            ],
            'trigger' => [
                'type' => 'end_of_turn',
            ],
            'cooldown' => 3,
        ]],
    ]);

    mockEncounterCombat([10, 5, 5], attackCount: 3);

    $firstTurn = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    expect($enemy->fresh()->current_health)->toBe(46)
        ->and($enemy->fresh()->ability_state['cooldowns'])
        ->toBe(['regenerative_flesh' => 3]);

    mockEncounterCombat([10, 5, 5], attackCount: 3);

    $secondTurn = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    expect($enemy->fresh()->current_health)->toBe(46)
        ->and($enemy->fresh()->ability_state['cooldowns'])
        ->toBe(['regenerative_flesh' => 2]);

    mockEncounterCombat([10, 5, 5], attackCount: 3);

    $thirdTurn = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    expect($enemy->fresh()->current_health)->toBe(46)
        ->and($enemy->fresh()->ability_state['cooldowns'])
        ->toBe(['regenerative_flesh' => 1]);

    mockEncounterCombat([10, 5, 5], attackCount: 3);

    $fourthTurn = app(FightEncounter::class)->execute(
        $hero,
        $encounter,
        $target->id,
    );

    expect($enemy->fresh()->current_health)->toBe(52)
        ->and($enemy->fresh()->ability_state['cooldowns'])
        ->toBe(['regenerative_flesh' => 3]);
});
