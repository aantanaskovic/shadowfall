<?php

use App\Actions\Game\CreateGame;
use App\Actions\Game\GenerateGameWorld;
use App\Catalogs\Game\QuestCatalog;
use App\Models\EncounterEnemy;
use App\Models\EnemyTemplate;
use App\Models\Game;
use App\Models\User;
use Database\Seeders\Game\EnemySeeder;
use LogicException;
use Mockery;

beforeEach(function () {
    $this->seed(EnemySeeder::class);
});

it('creates a game for the given user', function () {
    $user = User::factory()->create();

    $game = app(CreateGame::class)->handle($user);

    expect($game)
        ->toBeInstanceOf(Game::class)
        ->and($game->user_id)->toBe($user->id)
        ->and($user->fresh()->game->is($game))->toBeTrue();
});

it('creates a game with the default settings', function () {
    $user = User::factory()->create();

    $game = app(CreateGame::class)->handle($user);

    expect($game->settings)->toBe([
        'difficulty' => 'normal',
        'restore_health_after_battle' => true,
    ]);
});

it('generates the complete game world', function () {
    $user = User::factory()->create();

    $game = app(CreateGame::class)->handle($user);

    expect($game->targets()->count())->toBe(30)
        ->and($game->quests()->count())->toBe(count(QuestCatalog::all()))
        ->and($game->targets()->with('stages.encounters.enemies')->get()->sum(
            fn($target) => $target->stages->sum(
                fn($stage) => $stage->encounters->sum(
                    fn($encounter) => $encounter->enemies->count()
                )
            )
        ))->toBe(207);
});

it('does not create a hero automatically', function () {
    $user = User::factory()->create();

    $game = app(CreateGame::class)->handle($user);

    expect($game->hero()->exists())->toBeFalse();
});

it('does not allow a user to create more than one game', function () {
    $user = User::factory()->create();

    app(CreateGame::class)->handle($user);

    expect(fn() => app(CreateGame::class)->handle($user))
        ->toThrow(LogicException::class);

    expect(Game::where('user_id', $user->id)->count())->toBe(1);
});

it('rolls back game creation if world generation fails', function () {
    $user = User::factory()->create();

    $this->mock(
        GenerateGameWorld::class,
        function ($mock) {
            $mock->shouldReceive('handle')
                ->once()
                ->with(Mockery::type(Game::class))
                ->andThrow(new RuntimeException('World generation failed.'));
        }
    );

    expect(fn() => app(CreateGame::class)->handle($user))
        ->toThrow(RuntimeException::class, 'World generation failed.');

    expect(Game::where('user_id', $user->id)->exists())->toBeFalse();
});

it('generates enemies with reduced stats when creating an easy game', function () {
    $user = User::factory()->create();

    $game = app(CreateGame::class)->handle($user, 'easy');

    $template = EnemyTemplate::query()
        ->where('slug', 'coastal-bandit')
        ->firstOrFail();

    $enemy = EncounterEnemy::query()
        ->where('enemy_key', 'coastal-bandit')
        ->whereHas(
            'encounter.targetStage.target',
            fn($query) => $query->where('game_id', $game->id)
        )
        ->firstOrFail();

    expect($game->fresh()->settings['difficulty'])->toBe('easy')
        ->and($enemy->attack)->toBe(max(0, $template->attack - 2))
        ->and($enemy->defense)->toBe(max(0, $template->defense - 1));
});

it('generates enemies with increased stats when creating a hard game', function () {
    $user = User::factory()->create();

    $game = app(CreateGame::class)->handle($user, 'hard');

    $template = EnemyTemplate::query()
        ->where('slug', 'coastal-bandit')
        ->firstOrFail();

    $enemy = EncounterEnemy::query()
        ->where('enemy_key', 'coastal-bandit')
        ->whereHas(
            'encounter.targetStage.target',
            fn($query) => $query->where('game_id', $game->id)
        )
        ->firstOrFail();

    expect($game->fresh()->settings['difficulty'])->toBe('hard')
        ->and($enemy->attack)->toBe($template->attack + 2)
        ->and($enemy->defense)->toBe($template->defense + 1);
});
