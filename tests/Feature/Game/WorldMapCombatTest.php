<?php

use App\Actions\Game\Combat\ApplyAttackOutcome;
use App\Actions\Game\Combat\AttackRoll;
use App\Actions\Game\Combat\CalculateDamage;
use App\Actions\Game\Combat\DetermineAttackOutcome;
use App\Actions\Game\Combat\FightEncounter;
use App\Actions\Game\GenerateGameWorld;
use App\Models\Encounter;
use App\Models\EncounterEnemy;
use App\Models\Game;
use App\Models\Hero;
use App\Models\Target;
use App\Models\TargetStage;
use App\Models\User;
use Database\Seeders\Game\EnemySeeder;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Mockery;
use Mockery\MockInterface;

beforeEach(function () {
    $this->seed(EnemySeeder::class);
});

// function createWorldMapCombatContext(
//     array $heroAttributes = [],
//     array $encounterAttributes = [],
//     array $enemyAttributes = [],
// ): array {
//     $user = User::factory()->create();

//     $game = Game::factory()->create([
//         'user_id' => $user->id,
//     ]);

//     $hero = $game->hero()->create(array_merge([
//         'name' => 'Aldric',
//         'level' => 1,
//         'current_health' => 100,
//         'max_health' => 100,
//         'attack' => 20,
//         'defense' => 5,
//         'experience' => 0,
//         'gold' => 0,
//     ], $heroAttributes));

//     $target = Target::factory()->create([
//         'game_id' => $game->id,
//         'status' => 'available',
//     ]);

//     $stage = TargetStage::factory()->create([
//         'target_id' => $target->id,
//         'status' => 'available',
//     ]);

//     $encounter = Encounter::factory()->create(array_merge([
//         'target_stage_id' => $stage->id,
//         'status' => 'available',
//     ], $encounterAttributes));

//     $enemy = EncounterEnemy::factory()->create(array_merge([
//         'encounter_id' => $encounter->id,
//         'name' => 'Cave Troll',
//         'max_health' => 100,
//         'current_health' => 100,
//         'attack' => 10,
//         'defense' => 5,
//         'experience_reward' => 50,
//         'gold_reward' => 25,
//         'status' => 'alive',
//         'sort_order' => 0,
//     ], $enemyAttributes));

//     return compact(
//         'user',
//         'game',
//         'hero',
//         'target',
//         'stage',
//         'encounter',
//         'enemy',
//     );
// }

// function mockWorldMapCombatActions(array $damages): void
// {
//     $rolls = array_fill(0, count($damages), 50);

//     app()->instance(
//         AttackRoll::class,
//         Mockery::mock(AttackRoll::class, function (MockInterface $mock) use ($rolls) {
//             $mock->shouldReceive('execute')
//                 ->times(count($rolls))
//                 ->andReturn(...$rolls);
//         }),
//     );

//     app()->instance(
//         DetermineAttackOutcome::class,
//         Mockery::mock(DetermineAttackOutcome::class, function (MockInterface $mock) use ($damages) {
//             $mock->shouldReceive('execute')
//                 ->times(count($damages))
//                 ->andReturn(...array_map(
//                     fn() => ['outcome' => 'normal_hit'],
//                     $damages,
//                 ));
//         }),
//     );

//     app()->instance(
//         CalculateDamage::class,
//         Mockery::mock(CalculateDamage::class, function (MockInterface $mock) use ($damages) {
//             $mock->shouldReceive('execute')
//                 ->times(count($damages))
//                 ->andReturn(...$damages);
//         }),
//     );

//     app()->instance(
//         ApplyAttackOutcome::class,
//         new ApplyAttackOutcome(),
//     );
// }

it('allows an authenticated player to select an available encounter', function () {
    $context = createWorldMapCombatContext();

    Livewire::actingAs($context['user'])
        ->test('pages::game.world-map')
        ->call('enterLocation', $context['target']->id)
        ->call('selectEncounter', $context['encounter']->id)
        ->assertSet('selectedEncounterId', $context['encounter']->id)
        ->assertSet('isInCombat', false);
});

it('starts the selected encounter and displays the combat panel', function () {
    $context = createWorldMapCombatContext(
        enemyAttributes: [
            'current_health' => 20,
            'max_health' => 100,
            'status' => 'defeated',
        ],
    );

    Livewire::actingAs($context['user'])
        ->test('pages::game.world-map')
        ->call('enterLocation', $context['target']->id)
        ->call('selectEncounter', $context['encounter']->id)
        ->call('startBattle')
        ->assertSet('isInCombat', true)
        ->assertSet('selectedEncounterId', $context['encounter']->id);

    expect($context['encounter']->fresh()->status)->toBe('in_progress')
        ->and($context['enemy']->fresh()->status)->toBe('alive')
        ->and($context['enemy']->fresh()->current_health)->toBe(100);
});

it('does not allow a player to start an encounter belonging to another game', function () {
    $context = createWorldMapCombatContext();

    $otherUser = User::factory()->create();

    $otherGame = Game::factory()->create([
        'user_id' => $otherUser->id,
    ]);

    $otherGame->hero()->create([
        'name' => 'Other Hero',
        'level' => 1,
        'current_health' => 100,
        'max_health' => 100,
        'attack' => 20,
        'defense' => 5,
        'experience' => 0,
        'gold' => 0,
    ]);

    Livewire::actingAs($otherUser)
        ->test('pages::game.world-map')
        ->call('enterLocation', $context['target']->id)
        ->call('selectEncounter', $context['encounter']->id)
        ->assertSet('selectedEncounterId', null);

    expect($context['encounter']->fresh()->status)->toBe('available');
});

it('allows the player to select a living enemy', function () {
    $context = createWorldMapCombatContext();

    Livewire::actingAs($context['user'])
        ->test('pages::game.world-map')
        ->call('enterLocation', $context['target']->id)
        ->call('selectEncounter', $context['encounter']->id)
        ->call('startBattle')
        ->call('selectEnemy', $context['enemy']->id)
        ->assertSet('selectedEnemyId', $context['enemy']->id);
});

it('executes one attack and displays each attack in the combat log', function () {
    $context = createWorldMapCombatContext();

    mockWorldMapCombatActions([10, 5]);

    Livewire::actingAs($context['user'])
        ->test('pages::game.world-map')
        ->call('enterLocation', $context['target']->id)
        ->call('selectEncounter', $context['encounter']->id)
        ->call('startBattle')
        ->call('selectEnemy', $context['enemy']->id)
        ->call('attack')
        ->assertSet('combatOutcome', 'ongoing')
        ->assertSet('combatLog.0.attacker', 'hero')
        ->assertSet('combatLog.1.attacker', 'enemy');

    expect($context['enemy']->fresh()->current_health)->toBe(90)
        ->and($context['hero']->fresh()->current_health)->toBe(95);
});

it('keeps the selected enemy selected after an attack if it survives', function () {
    $context = createWorldMapCombatContext();

    $secondEnemy = EncounterEnemy::factory()->create([
        'encounter_id' => $context['encounter']->id,
        'name' => 'Ash Wolf',
        'max_health' => 100,
        'current_health' => 100,
        'attack' => 10,
        'defense' => 5,
        'status' => 'alive',
        'sort_order' => 1,
    ]);

    mockWorldMapCombatActions([10, 1, 1]);

    $component = Livewire::actingAs($context['user'])
        ->test('pages::game.world-map')
        ->call('enterLocation', $context['target']->id)
        ->call('selectEncounter', $context['encounter']->id)
        ->call('startBattle')
        ->call('selectEnemy', $secondEnemy->id)
        ->call('attack');

    expect($component->get('selectedEnemyId'))->toBe($secondEnemy->id)
        ->and($secondEnemy->fresh()->status)->toBe('alive');
});

it('selects the first living enemy when the selected enemy is defeated', function () {
    $context = createWorldMapCombatContext();

    $secondEnemy = EncounterEnemy::factory()->create([
        'encounter_id' => $context['encounter']->id,
        'name' => 'Ash Wolf',
        'max_health' => 5,
        'current_health' => 5,
        'attack' => 10,
        'defense' => 5,
        'status' => 'alive',
        'sort_order' => 1,
    ]);

    mockWorldMapCombatActions([10, 1]);

    $component = Livewire::actingAs($context['user'])
        ->test('pages::game.world-map')
        ->call('enterLocation', $context['target']->id)
        ->call('selectEncounter', $context['encounter']->id)
        ->call('startBattle')
        ->call('selectEnemy', $secondEnemy->id)
        ->call('attack');

    expect($secondEnemy->fresh()->status)->toBe('defeated')
        ->and($component->get('selectedEnemyId'))->toBe($context['enemy']->id);
});

it('displays victory and awards rewards when the last enemy is defeated', function () {
    $context = createWorldMapCombatContext(
        enemyAttributes: [
            'current_health' => 10,
            'max_health' => 10,
        ],
    );

    mockWorldMapCombatActions([10]);

    $component = Livewire::actingAs($context['user'])
        ->test('pages::game.world-map')
        ->call('enterLocation', $context['target']->id)
        ->call('selectEncounter', $context['encounter']->id)
        ->call('startBattle')
        ->call('selectEnemy', $context['enemy']->id)
        ->call('attack')
        ->assertSet('combatOutcome', 'victory')
        ->assertSet('combatRewards', [
            'experience' => 50,
            'gold' => 25,
        ])
        ->assertSee('50 XP')
        ->assertSee('25 Gold');

    expect($context['encounter']->fresh()->status)->toBe('completed')
        ->and($context['hero']->fresh()->experience)->toBe(50)
        ->and($context['hero']->fresh()->gold)->toBe(25);
});


it('displays the defeat outcome and preserves the final combat round', function () {
    $context = createWorldMapCombatContext(
        heroAttributes: ['current_health' => 5],
    );

    mockWorldMapCombatActions([1, 10]);

    $component = Livewire::actingAs($context['user'])
        ->test('pages::game.world-map')
        ->call('enterLocation', $context['target']->id)
        ->call('selectEncounter', $context['encounter']->id)
        ->call('startBattle')
        ->call('selectEnemy', $context['enemy']->id)
        ->call('attack')
        ->assertSet('showDefeatOutcome', false)
        ->assertSet('combatOutcome', 'defeat')
        ->assertSet('isInCombat', false)
        ->assertNoRedirect();

    $combatLog = $component->get('combatLog');

    expect($context['hero']->fresh()->current_health)->toBe(1)
        ->and($context['encounter']->fresh()->status)->toBe('available')
        ->and($context['enemy']->fresh()->status)->toBe('alive')
        ->and($context['enemy']->fresh()->current_health)->toBe(100)
        ->and($combatLog)->toHaveCount(2)
        ->and($combatLog[0]['attacker'])->toBe('hero')
        ->and($combatLog[1]['attacker'])->toBe('enemy')
        ->and($combatLog[1]['name'])->toBe('Cave Troll')
        ->and($context['hero']->fresh()->experience)->toBe(0)
        ->and($context['hero']->fresh()->gold)->toBe(0);
});

it('returns to the tavern when the player confirms the defeat screen', function () {
    $context = createWorldMapCombatContext(
        heroAttributes: ['current_health' => 5],
    );

    mockWorldMapCombatActions([1, 10]);

    Livewire::actingAs($context['user'])
        ->test('pages::game.world-map')
        ->call('enterLocation', $context['target']->id)
        ->call('selectEncounter', $context['encounter']->id)
        ->call('startBattle')
        ->call('attack')
        ->call('finishCombatSequence')
        ->assertSet('showDefeatOutcome', true)
        ->call('returnToTavern')
        ->assertRedirect(route('game.tavern'));
});

it('does not return to the tavern before the defeat sequence finishes', function () {
    $context = createWorldMapCombatContext(
        heroAttributes: ['current_health' => 5],
    );

    mockWorldMapCombatActions([1, 10]);

    Livewire::actingAs($context['user'])
        ->test('pages::game.world-map')
        ->call('enterLocation', $context['target']->id)
        ->call('selectEncounter', $context['encounter']->id)
        ->call('startBattle')
        ->call('attack')
        ->call('returnToTavern')
        ->assertSet('showDefeatOutcome', false)
        ->assertNoRedirect();
});

it('retreats from an encounter and returns to the target map without restoring health', function () {
    [
        'user' => $user,
        'hero' => $hero,
        'target' => $target,
        'encounter' => $encounter,
    ] = createWorldMapCombatContext(
        ['current_health' => 65],
    );

    Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterLocation', $target->id)
        ->call('selectEncounter', $encounter->id)
        ->call('startBattle')
        ->assertSet('isInCombat', true)
        ->call('retreat')
        ->assertSet('mapLevel', 'target')
        ->assertSet('isInCombat', false)
        ->assertSet('selectedEncounterId', null)
        ->assertNoRedirect();

    expect($hero->fresh()->current_health)->toBe(65)
        ->and($encounter->fresh()->status)->toBe('available');
});

it('automatically selects the first living enemy when starting a battle', function () {
    $context = createWorldMapCombatContext();

    $firstEnemy = EncounterEnemy::factory()->create([
        'encounter_id' => $context['encounter']->id,
        'name' => 'Forest Spider',
        'max_health' => 30,
        'current_health' => 0,
        'status' => 'defeated',
        'sort_order' => -1,
    ]);

    $component = Livewire::actingAs($context['user'])
        ->test('pages::game.world-map')
        ->call('enterLocation', $context['target']->id)
        ->call('selectEncounter', $context['encounter']->id)
        ->call('startBattle');

    expect($firstEnemy->fresh()->status)->toBe('alive')
        ->and($component->get('selectedEnemyId'))->toBe($firstEnemy->id)
        ->and($component->get('isInCombat'))->toBeTrue();
});

it('allows all surviving enemies to counterattack in sort order', function () {
    $context = createWorldMapCombatContext();

    EncounterEnemy::factory()->create([
        'encounter_id' => $context['encounter']->id,
        'name' => 'Ash Wolf',
        'max_health' => 100,
        'current_health' => 100,
        'attack' => 10,
        'defense' => 5,
        'status' => 'alive',
        'sort_order' => 1,
    ]);

    EncounterEnemy::factory()->create([
        'encounter_id' => $context['encounter']->id,
        'name' => 'Cave Spider',
        'max_health' => 100,
        'current_health' => 100,
        'attack' => 10,
        'defense' => 5,
        'status' => 'alive',
        'sort_order' => 2,
    ]);

    mockWorldMapCombatActions([1, 1, 1, 1]);

    $component = Livewire::actingAs($context['user'])
        ->test('pages::game.world-map')
        ->call('enterLocation', $context['target']->id)
        ->call('selectEncounter', $context['encounter']->id)
        ->call('startBattle')
        ->call('attack');

    $rounds = $component->instance()->combatLog;

    expect(array_map(
        fn(array $round): string => $round['attacker'] . ':' . $round['name'],
        $rounds,
    ))->toBe([
        'hero:Cave Troll',
        'enemy:Cave Troll',
        'enemy:Ash Wolf',
        'enemy:Cave Spider',
    ]);
});

it('does not allow a defeated enemy to counterattack', function () {
    $context = createWorldMapCombatContext(
        enemyAttributes: [
            'max_health' => 5,
            'current_health' => 5,
        ],
    );

    $secondEnemy = EncounterEnemy::factory()->create([
        'encounter_id' => $context['encounter']->id,
        'name' => 'Ash Wolf',
        'max_health' => 100,
        'current_health' => 100,
        'attack' => 10,
        'defense' => 5,
        'status' => 'alive',
        'sort_order' => 1,
    ]);

    mockWorldMapCombatActions([10, 2]);

    $component = Livewire::actingAs($context['user'])
        ->test('pages::game.world-map')
        ->call('enterLocation', $context['target']->id)
        ->call('selectEncounter', $context['encounter']->id)
        ->call('startBattle')
        ->call('attack');

    $rounds = $component->instance()->combatLog;

    expect($context['enemy']->fresh()->status)->toBe('defeated')
        ->and($context['enemy']->fresh()->current_health)->toBe(0)
        ->and($secondEnemy->fresh()->current_health)->toBe(100)
        ->and(array_map(
            fn(array $round): string => $round['attacker'] . ':' . $round['name'],
            $rounds,
        ))->toBe([
            'hero:Cave Troll',
            'enemy:Ash Wolf',
        ]);
});

it('does not allow another attack after an encounter has been completed', function () {
    $context = createWorldMapCombatContext();

    mockWorldMapCombatActions([100]);

    $component = Livewire::actingAs($context['user'])
        ->test('pages::game.world-map')
        ->call('enterLocation', $context['target']->id)
        ->call('selectEncounter', $context['encounter']->id)
        ->call('startBattle')
        ->call('attack')
        ->assertSet('combatOutcome', 'victory')
        ->assertSet('isInCombat', false)
        ->assertSet('selectedEnemyId', null);

    $heroAfterVictory = $context['hero']->fresh()->only([
        'current_health',
        'experience',
        'gold',
        'level',
    ]);

    $combatLogAfterVictory = $component->instance()->combatLog;

    $component->call('attack');

    expect($context['encounter']->fresh()->status)->toBe('completed')
        ->and($context['enemy']->fresh()->status)->toBe('defeated')
        ->and($context['hero']->fresh()->only([
            'current_health',
            'experience',
            'gold',
            'level',
        ]))->toBe($heroAfterVictory)
        ->and($component->instance()->combatLog)->toBe($combatLogAfterVictory);
});

it('completes a target stage when all its encounters are completed', function () {
    $context = createWorldMapCombatContext();

    Encounter::factory()->create([
        'target_stage_id' => $context['stage']->id,
        'status' => 'completed',
        'sort_order' => 1,
    ]);

    mockWorldMapCombatActions([100]);

    Livewire::actingAs($context['user'])
        ->test('pages::game.world-map')
        ->call('enterLocation', $context['target']->id)
        ->call('selectEncounter', $context['encounter']->id)
        ->call('startBattle')
        ->call('attack')
        ->assertSet('combatOutcome', 'victory');

    expect($context['stage']->fresh()->status)->toBe('completed');
});

it('does not complete a target stage while other encounters remain unfinished', function () {
    $context = createWorldMapCombatContext();

    $remainingEncounter = Encounter::factory()->create([
        'target_stage_id' => $context['stage']->id,
        'status' => 'available',
        'sort_order' => 1,
    ]);

    mockWorldMapCombatActions([100]);

    Livewire::actingAs($context['user'])
        ->test('pages::game.world-map')
        ->call('enterLocation', $context['target']->id)
        ->call('selectEncounter', $context['encounter']->id)
        ->call('startBattle')
        ->call('attack')
        ->assertSet('combatOutcome', 'victory');

    expect($remainingEncounter->fresh()->status)->toBe('available')
        ->and($context['stage']->fresh()->status)->not->toBe('completed')
        ->and($context['target']->fresh()->status)->not->toBe('completed');
});

it('completes a target and unlocks eligible targets when all stages are completed', function () {
    $context = createWorldMapCombatContext();

    // Complete the second encounter in the current stage.
    Encounter::factory()->create([
        'target_stage_id' => $context['stage']->id,
        'status' => 'completed',
        'sort_order' => 1,
    ]);

    // Create the remaining two completed stages.
    foreach ([1, 2] as $sortOrder) {
        $stage = TargetStage::factory()->create([
            'target_id' => $context['target']->id,
            'status' => 'completed',
            'sort_order' => $sortOrder,
        ]);

        foreach ([0, 1] as $encounterOrder) {
            Encounter::factory()->create([
                'target_stage_id' => $stage->id,
                'status' => 'completed',
                'sort_order' => $encounterOrder,
            ]);
        }
    }

    $eligibleTarget = Target::factory()->create([
        'game_id' => $context['game']->id,
        'status' => 'locked',
    ]);

    DB::table('target_requirements')->insert([
        'target_id' => $eligibleTarget->id,
        'required_target_id' => $context['target']->id,
        'type' => 'target_completed',
        'quantity' => 1,
    ]);

    $unmetPrerequisite = Target::factory()->create([
        'game_id' => $context['game']->id,
        'status' => 'locked',
    ]);

    $lockedTarget = Target::factory()->create([
        'game_id' => $context['game']->id,
        'status' => 'locked',
    ]);

    DB::table('target_requirements')->insert([
        [
            'target_id' => $lockedTarget->id,
            'required_target_id' => $context['target']->id,
            'type' => 'target_completed',
            'quantity' => 1,
        ],
        [
            'target_id' => $lockedTarget->id,
            'required_target_id' => $unmetPrerequisite->id,
            'type' => 'target_completed',
            'quantity' => 1,
        ],
    ]);

    $otherUser = User::factory()->create();

    $otherGame = Game::factory()->create([
        'user_id' => $otherUser->id,
    ]);

    $foreignTarget = Target::factory()->create([
        'game_id' => $otherGame->id,
        'status' => 'locked',
    ]);

    mockWorldMapCombatActions([100]);

    Livewire::actingAs($context['user'])
        ->test('pages::game.world-map')
        ->call('enterLocation', $context['target']->id)
        ->call('selectEncounter', $context['encounter']->id)
        ->call('startBattle')
        ->call('attack')
        ->assertSet('combatOutcome', 'victory');

    expect($context['stage']->fresh()->status)->toBe('completed')
        ->and($context['target']->fresh()->status)->toBe('completed')
        ->and($eligibleTarget->fresh()->status)->toBe('available')
        ->and($lockedTarget->fresh()->status)->toBe('locked')
        ->and($foreignTarget->fresh()->status)->toBe('locked');
});

it('unlocks a stage and only its first encounter when all encounters in the previous stage are completed', function () {
    $context = createWorldMapCombatContext();

    $remainingEncounter = Encounter::factory()->create([
        'target_stage_id' => $context['stage']->id,
        'sort_order' => 1,
        'status' => 'completed',
    ]);

    $nextStage = TargetStage::factory()->create([
        'target_id' => $context['target']->id,
        'sort_order' => $context['stage']->sort_order + 1,
        'status' => 'locked',
    ]);

    $nextStageEncounters = collect([0, 1])->map(
        fn(int $sortOrder) => Encounter::factory()->create([
            'target_stage_id' => $nextStage->id,
            'sort_order' => $sortOrder,
            'status' => 'locked',
        ]),
    );

    mockWorldMapCombatActions([100]);

    Livewire::actingAs($context['user'])
        ->test('pages::game.world-map')
        ->call('enterLocation', $context['target']->id)
        ->call('selectEncounter', $context['encounter']->id)
        ->call('startBattle')
        ->call('attack')
        ->assertSet('combatOutcome', 'victory');

    expect($remainingEncounter->fresh()->status)->toBe('completed')
        ->and($context['stage']->fresh()->status)->toBe('completed')
        ->and($nextStage->fresh()->status)->toBe('available')
        ->and($nextStageEncounters->first()->fresh()->status)->toBe('available')
        ->and($nextStageEncounters->skip(1)->every(
            fn(Encounter $encounter): bool => $encounter->fresh()->status === 'locked',
        ))->toBeTrue()
        ->and($context['target']->fresh()->status)->toBe('available');
});

it('does not sequentially unlock encounters within an available stage', function () {
    $context = createWorldMapCombatContext();

    $otherEncounter = Encounter::factory()->create([
        'target_stage_id' => $context['stage']->id,
        'sort_order' => $context['encounter']->sort_order + 1,
        'status' => 'available',
    ]);

    mockWorldMapCombatActions([100]);

    Livewire::actingAs($context['user'])
        ->test('pages::game.world-map')
        ->call('enterLocation', $context['target']->id)
        ->call('selectEncounter', $context['encounter']->id)
        ->call('startBattle')
        ->call('attack')
        ->assertSet('combatOutcome', 'victory');

    expect($context['encounter']->fresh()->status)->toBe('completed')
        ->and($otherEncounter->fresh()->status)->toBe('available')
        ->and($context['stage']->fresh()->status)->toBe('available')
        ->and($context['target']->fresh()->status)->toBe('available');
});

it('does not complete a stage while another encounter remains unfinished', function () {
    $context = createWorldMapCombatContext();

    $remainingEncounter = Encounter::factory()->create([
        'target_stage_id' => $context['stage']->id,
        'sort_order' => $context['encounter']->sort_order + 1,
        'status' => 'available',
    ]);

    mockWorldMapCombatActions([100]);

    Livewire::actingAs($context['user'])
        ->test('pages::game.world-map')
        ->call('enterLocation', $context['target']->id)
        ->call('selectEncounter', $context['encounter']->id)
        ->call('startBattle')
        ->call('attack')
        ->assertSet('combatOutcome', 'victory');

    expect($remainingEncounter->fresh()->status)->toBe('available')
        ->and($context['stage']->fresh()->status)->toBe('available')
        ->and($context['target']->fresh()->status)->toBe('available');
});

it('dispatches the new hero level after winning an encounter with a level up', function () {
    $context = createWorldMapCombatContext();

    $fightEncounter = Mockery::mock(FightEncounter::class);

    $fightEncounter->shouldReceive('execute')
        ->once()
        ->andReturnUsing(function (
            Hero $hero,
            Encounter $encounter,
            int $targetEnemyId,
        ): array {
            $hero->update([
                'level' => 2,
                'current_health' => 100,
            ]);

            return [
                'outcome' => 'victory',
                'hero' => [
                    'current_health' => 100,
                    'max_health' => 100,
                    'attack' => 20,
                    'defense' => 5,
                ],
                'enemies' => [],
                'rounds' => [
                    [
                        'attacker' => 'hero',
                        'enemy_id' => $targetEnemyId,
                        'name' => 'Cave Troll',
                        'outcome' => 'normal_hit',
                        'damage' => 100,
                    ],
                ],
                'level_ups' => [
                    [
                        'level' => 2,
                    ],
                ],
                'rewards' => [
                    'experience' => 50,
                    'gold' => 25,
                ],
            ];
        });

    app()->instance(FightEncounter::class, $fightEncounter);

    Livewire::actingAs($context['user'])
        ->test('pages::game.world-map')
        ->call('enterLocation', $context['target']->id)
        ->call('selectEncounter', $context['encounter']->id)
        ->call('startBattle')
        ->call('attack')
        ->assertSet('combatOutcome', 'victory')
        ->assertDispatched(
            'combat-sequence',
            fn(string $event, array $data): bool =>
            $data['levelUp'] === 2,
        );
});

it('does not dispatch a level up notification after winning without a level up', function () {
    $context = createWorldMapCombatContext();

    $fightEncounter = Mockery::mock(FightEncounter::class);

    $fightEncounter->shouldReceive('execute')
        ->once()
        ->andReturn([
            'outcome' => 'victory',
            'hero' => [
                'current_health' => 100,
                'max_health' => 100,
                'attack' => 20,
                'defense' => 5,
            ],
            'enemies' => [],
            'rounds' => [
                [
                    'attacker' => 'hero',
                    'enemy_id' => $context['enemy']->id,
                    'name' => 'Cave Troll',
                    'outcome' => 'normal_hit',
                    'damage' => 100,
                ],
            ],
            'level_ups' => [],
            'rewards' => [
                'experience' => 50,
                'gold' => 25,
            ],
        ]);

    app()->instance(FightEncounter::class, $fightEncounter);

    Livewire::actingAs($context['user'])
        ->test('pages::game.world-map')
        ->call('enterLocation', $context['target']->id)
        ->call('selectEncounter', $context['encounter']->id)
        ->call('startBattle')
        ->call('attack')
        ->assertSet('combatOutcome', 'victory')
        ->assertDispatched(
            'combat-sequence',
            fn(string $event, array $data): bool =>
            $data['levelUp'] === null,
        );
});

it('completes the starting region through livewire combat and unlocks its main target', function () {
    $user = User::factory()->create();

    $game = Game::factory()->create([
        'user_id' => $user->id,
    ]);

    $game->hero()->create([
        'name' => 'Aldric',
        'level' => 1,
        'current_health' => 100,
        'max_health' => 100,
        'attack' => 1000,
        'defense' => 5,
        'experience' => 0,
        'gold' => 0,
    ]);

    app(GenerateGameWorld::class)->handle($game);

    app()->instance(
        AttackRoll::class,
        Mockery::mock(AttackRoll::class, function ($mock) {
            $mock->shouldReceive('execute')
                ->zeroOrMoreTimes()
                ->andReturn(50);
        }),
    );

    app()->instance(
        DetermineAttackOutcome::class,
        Mockery::mock(DetermineAttackOutcome::class, function ($mock) {
            $mock->shouldReceive('execute')
                ->zeroOrMoreTimes()
                ->andReturn(['outcome' => 'normal_hit']);
        }),
    );

    app()->instance(
        CalculateDamage::class,
        Mockery::mock(CalculateDamage::class, function ($mock) {
            $mock->shouldReceive('execute')
                ->zeroOrMoreTimes()
                ->andReturnUsing(
                    fn(int $attack, int $defense): int =>
                    $attack >= 1000 ? 1000 : 0,
                );
        }),
    );

    app()->instance(
        ApplyAttackOutcome::class,
        new ApplyAttackOutcome(),
    );

    $region = $game->regions()
        ->where('slug', 'forsaken-coast')
        ->firstOrFail();

    $regularTargets = $game->targets()
        ->where('region_id', $region->id)
        ->where('is_main', false)
        ->orderBy('sort_order')
        ->get();

    $mainTarget = $game->targets()
        ->where('region_id', $region->id)
        ->where('slug', 'bandit-fortress')
        ->firstOrFail();

    expect($regularTargets)->toHaveCount(4)
        ->and($mainTarget->status)->toBe('locked');

    foreach ($regularTargets as $target) {
        expect($target->status)->toBe('available');
    }

    $component = Livewire::actingAs($user)
        ->test('pages::game.world-map')
        ->call('enterRegion', $region->id);

    $completeTarget = function (Target $target) use ($component): void {
        $component
            ->call('enterLocation', $target->id)
            ->assertSet('selectedTargetId', $target->id);

        while (true) {
            $encounter = Encounter::query()
                ->join(
                    'target_stages',
                    'encounters.target_stage_id',
                    '=',
                    'target_stages.id',
                )
                ->where('target_stages.target_id', $target->id)
                ->where('encounters.status', 'available')
                ->orderBy('target_stages.sort_order')
                ->orderBy('encounters.sort_order')
                ->select('encounters.*')
                ->first();

            if (! $encounter) {
                break;
            }

            $component
                ->call('selectEncounter', $encounter->id)
                ->assertSet('selectedEncounterId', $encounter->id)
                ->call('startBattle')
                ->assertSet('isInCombat', true);

            $attacks = 0;

            while ($encounter->fresh()->status === 'in_progress' && $attacks < 20) {
                $component->call('attack');

                $attacks++;
            }

            expect($encounter->fresh()->status)->toBe('completed');
        }

        expect($target->fresh()->status)->toBe('completed');
    };

    foreach ($regularTargets as $index => $target) {
        $completeTarget($target);

        if ($index < 3) {
            expect($mainTarget->fresh()->status)->toBe('locked');
        }
    }

    expect($mainTarget->fresh()->status)->toBe('available');

    $completeTarget($mainTarget);

    expect($mainTarget->fresh()->status)->toBe('completed')
        ->and($mainTarget->stages()
            ->where('status', '!=', 'completed')
            ->exists())->toBeFalse();
});
