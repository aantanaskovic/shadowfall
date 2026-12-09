<?php

use App\Actions\Game\Combat\ApplyAttackOutcome;
use App\Actions\Game\Combat\AttackRoll;
use App\Actions\Game\Combat\DetermineAttackOutcome;
use App\Actions\Game\Combat\FightEnemy;
use App\Models\Hero;
use Mockery;

function createCombatHero(array $attributes = []): Hero
{
    return Hero::factory()->create(array_merge([
        'current_health' => 100,
        'max_health' => 100,
        'attack' => 20,
        'defense' => 5,
    ], $attributes));
}

function createCombatEnemy(array $attributes = []): array
{
    return array_merge([
        'name' => 'Cave Troll',
        'level' => 1,
        'current_health' => 100,
        'max_health' => 100,
        'attack' => 15,
        'defense' => 5,
    ], $attributes);
}

function mockCombatActions(
    array $rolls = [50, 50],
    array $outcomes = ['normal_hit', 'normal_hit'],
): void {
    $attackRoll = Mockery::mock(AttackRoll::class);

    $attackRoll->shouldReceive('execute')
        ->times(count($rolls))
        ->andReturn(...$rolls);

    app()->instance(AttackRoll::class, $attackRoll);

    $multipliers = [
        'critical_hit' => 2.0,
        'perfect_strike' => 1.5,
        'heavy_strike' => 1.25,
        'normal_hit' => 1.0,
        'awkward_attack' => 0.6,
        'deflected_attack' => 0.3,
        'miss' => 0.0,
    ];

    $attackOutcomes = array_map(
        fn(string $outcome): array => [
            'outcome' => $outcome,
            'damage_multiplier' => $multipliers[$outcome],
        ],
        $outcomes,
    );

    $determineOutcome = Mockery::mock(DetermineAttackOutcome::class);

    $determineOutcome->shouldReceive('execute')
        ->times(count($rolls))
        ->with(Mockery::type('int'))
        ->andReturn(...$attackOutcomes);

    app()->instance(DetermineAttackOutcome::class, $determineOutcome);
}

it('executes one hero attack and one enemy counterattack', function () {
    $hero = createCombatHero();
    $enemy = createCombatEnemy();

    mockCombatActions();

    $result = app(FightEnemy::class)->execute($hero, $enemy);

    expect($result['outcome'])->toBe('ongoing')
        ->and($result['hero']['current_health'])->toBe(90)
        ->and($result['enemy']['current_health'])->toBe(85)
        ->and($result['rounds'])->toHaveCount(2);
});

it('does not execute an enemy counterattack when the enemy is defeated', function () {
    $hero = createCombatHero();

    $enemy = createCombatEnemy([
        'current_health' => 10,
    ]);

    mockCombatActions(
        rolls: [50],
        outcomes: ['normal_hit'],
    );

    $result = app(FightEnemy::class)->execute($hero, $enemy);

    expect($result['outcome'])->toBe('victory')
        ->and($result['hero']['current_health'])->toBe(100)
        ->and($result['enemy']['current_health'])->toBe(0)
        ->and($result['rounds'])->toHaveCount(1);
});

it('returns ongoing when both hero and enemy survive their attacks', function () {
    $hero = createCombatHero();
    $enemy = createCombatEnemy();

    mockCombatActions();

    $result = app(FightEnemy::class)->execute($hero, $enemy);

    expect($result['outcome'])->toBe('ongoing')
        ->and($result['hero']['current_health'])->toBeGreaterThan(0)
        ->and($result['enemy']['current_health'])->toBeGreaterThan(0);
});

it('returns defeat when the enemy defeats the hero', function () {
    $hero = createCombatHero([
        'current_health' => 5,
    ]);

    $enemy = createCombatEnemy();

    mockCombatActions();

    $result = app(FightEnemy::class)->execute($hero, $enemy);

    expect($result['outcome'])->toBe('defeat')
        ->and($result['hero']['current_health'])->toBe(1)
        ->and($result['enemy']['current_health'])->toBe(85);
});

it('does not allow enemy health to fall below zero', function () {
    $hero = createCombatHero();

    $enemy = createCombatEnemy([
        'current_health' => 1,
    ]);

    mockCombatActions(
        rolls: [50],
        outcomes: ['normal_hit'],
    );

    $result = app(FightEnemy::class)->execute($hero, $enemy);

    expect($result['enemy']['current_health'])->toBe(0);
});

it('does not allow hero health to fall below zero before defeat handling', function () {
    $hero = createCombatHero([
        'current_health' => 1,
    ]);

    $enemy = createCombatEnemy();

    mockCombatActions();

    $result = app(FightEnemy::class)->execute($hero, $enemy);

    expect($result['hero']['current_health'])->toBe(1)
        ->and($result['outcome'])->toBe('defeat');
});

it('applies critical damage to the hero attack', function () {
    $hero = createCombatHero();
    $enemy = createCombatEnemy();

    mockCombatActions(
        rolls: [50, 50],
        outcomes: ['critical_hit', 'normal_hit'],
    );

    $result = app(FightEnemy::class)->execute($hero, $enemy);

    expect($result['enemy']['current_health'])->toBe(70);
});

it('includes separate combat report entries for each executed attack', function () {
    $hero = createCombatHero();
    $enemy = createCombatEnemy();

    mockCombatActions();

    $result = app(FightEnemy::class)->execute($hero, $enemy);

    expect($result['rounds'])->toHaveCount(2)
        ->and($result['rounds'][0])->toMatchArray([
            'attacker' => 'hero',
            'outcome' => 'normal_hit',
            'damage' => 15,
        ])
        ->and($result['rounds'][1])->toMatchArray([
            'attacker' => 'enemy',
            'outcome' => 'normal_hit',
            'damage' => 10,
        ]);
});

it('executes only one combat turn per invocation', function () {
    $hero = createCombatHero();
    $enemy = createCombatEnemy();

    mockCombatActions();

    $result = app(FightEnemy::class)->execute($hero, $enemy);

    expect($result['rounds'])->toHaveCount(2);
});
