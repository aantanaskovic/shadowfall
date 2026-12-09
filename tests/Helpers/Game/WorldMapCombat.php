<?php

use App\Actions\Game\Combat\ApplyAttackOutcome;
use App\Actions\Game\Combat\AttackRoll;
use App\Actions\Game\Combat\CalculateDamage;
use App\Actions\Game\Combat\DetermineAttackOutcome;
use App\Models\Encounter;
use App\Models\EncounterEnemy;
use App\Models\Game;
use App\Models\Target;
use App\Models\TargetStage;
use App\Models\User;
use Mockery\MockInterface;

function createWorldMapCombatContext(
    array $heroAttributes = [],
    array $encounterAttributes = [],
    array $enemyAttributes = [],
): array {
    $user = User::factory()->create();

    $game = Game::factory()->create([
        'user_id' => $user->id,
    ]);

    $hero = $game->hero()->create(array_merge([
        'name' => 'Aldric',
        'level' => 1,
        'current_health' => 100,
        'max_health' => 100,
        'attack' => 20,
        'defense' => 5,
        'experience' => 0,
        'gold' => 0,
    ], $heroAttributes));

    $target = Target::factory()->create([
        'game_id' => $game->id,
        'status' => 'available',
    ]);

    $stage = TargetStage::factory()->create([
        'target_id' => $target->id,
        'status' => 'available',
    ]);

    $encounter = Encounter::factory()->create(array_merge([
        'target_stage_id' => $stage->id,
        'status' => 'available',
    ], $encounterAttributes));

    $enemy = EncounterEnemy::factory()->create(array_merge([
        'encounter_id' => $encounter->id,
        'name' => 'Cave Troll',
        'max_health' => 100,
        'current_health' => 100,
        'attack' => 10,
        'defense' => 5,
        'experience_reward' => 50,
        'gold_reward' => 25,
        'status' => 'alive',
        'sort_order' => 0,
    ], $enemyAttributes));

    return compact(
        'user',
        'game',
        'hero',
        'target',
        'stage',
        'encounter',
        'enemy',
    );
}

function mockWorldMapCombatActions(array $damages): void
{
    $rolls = array_fill(0, count($damages), 50);

    app()->instance(
        AttackRoll::class,
        \Mockery::mock(AttackRoll::class, function (MockInterface $mock) use ($rolls) {
            $mock->shouldReceive('execute')
                ->times(count($rolls))
                ->andReturn(...$rolls);
        }),
    );

    app()->instance(
        DetermineAttackOutcome::class,
        \Mockery::mock(DetermineAttackOutcome::class, function (MockInterface $mock) use ($damages) {
            $mock->shouldReceive('execute')
                ->times(count($damages))
                ->andReturn(...array_map(
                    fn() => ['outcome' => 'normal_hit'],
                    $damages,
                ));
        }),
    );

    app()->instance(
        CalculateDamage::class,
        \Mockery::mock(CalculateDamage::class, function (MockInterface $mock) use ($damages) {
            $mock->shouldReceive('execute')
                ->times(count($damages))
                ->andReturn(...$damages);
        }),
    );

    app()->instance(
        ApplyAttackOutcome::class,
        new ApplyAttackOutcome(),
    );
}
