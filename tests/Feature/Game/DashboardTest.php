<?php

use App\Catalogs\Game\QuestCatalog;
use App\Models\Encounter;
use App\Models\EncounterEnemy;
use App\Models\Game;
use App\Models\Hero;
use App\Models\QuestObjective;
use App\Models\TargetStage;
use App\Models\User;
use Database\Seeders\Game\EnemySeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(EnemySeeder::class);
});

it('redirects guests to the login page', function () {
    $this->get(route('game.dashboard'))
        ->assertRedirect(route('login'));
});

it('displays the game hub to an authenticated user without a game', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('game.dashboard'))
        ->assertOk()
        ->assertSee('Begin Journey');
});

it('allows a user with an existing game to continue the game', function () {
    $user = User::factory()->create();
    $user->game()->create();

    $this->actingAs($user)
        ->get(route('game.dashboard'))
        ->assertOk()
        ->assertSee('Continue Game');
});

it('redirects a user to the tavern when continuing an existing game', function () {
    $user = User::factory()->create();
    $user->game()->create();

    $this->actingAs($user);

    Livewire::test('pages::game.dashboard')
        ->call('continueGame')
        ->assertRedirect(route('game.tavern'));
});

it('creates a new game with the selected difficulty', function (string $difficulty) {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('pages::game.dashboard')
        ->set('difficulty', $difficulty)
        ->call('createGame')
        ->assertRedirect(route('game.tavern'));

    $game = $user->fresh()->game;

    expect($game)->not->toBeNull()
        ->and($game->settings['difficulty'])->toBe($difficulty)
        ->and($game->settings['restore_health_after_battle'])->toBeTrue()
        ->and($game->hero)->toBeNull();
})->with([
    'easy' => 'easy',
    'normal' => 'normal',
    'hard' => 'hard',
]);

it('does not create a game when the selected difficulty is invalid', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('pages::game.dashboard')
        ->set('difficulty', 'impossible')
        ->call('createGame')
        ->assertHasErrors(['difficulty']);

    expect($user->fresh()->game)->toBeNull();
});

it('requires confirmation before replacing an existing game', function () {
    $user = User::factory()->create();
    $game = $user->game()->create();

    $this->actingAs($user);

    Livewire::test('pages::game.dashboard')
        ->set('difficulty', 'hard')
        ->call('createGame')
        ->assertSet('showResetConfirmation', true);

    expect($user->fresh()->game->id)->toBe($game->id);
});

it('does not replace an existing game when reset confirmation is cancelled', function () {
    $user = User::factory()->create();
    $game = $user->game()->create();
    $hero = Hero::factory()->for($game)->create();

    $this->actingAs($user);

    Livewire::test('pages::game.dashboard')
        ->set('difficulty', 'hard')
        ->call('createGame')
        ->call('cancelReset');

    expect($user->fresh()->game->id)->toBe($game->id)
        ->and($game->fresh()->hero->id)->toBe($hero->id);
});

it('replaces an existing game after reset confirmation', function () {
    $user = User::factory()->create();
    $oldGame = $user->game()->create();
    Hero::factory()->for($oldGame)->create();

    $this->actingAs($user);

    Livewire::test('pages::game.dashboard')
        ->set('difficulty', 'hard')
        ->call('createGame')
        ->assertSet('showResetConfirmation', true)
        ->call('confirmReset')
        ->assertRedirect(route('game.tavern'));

    $newGame = $user->fresh()->game;

    expect($newGame)->not->toBeNull()
        ->and($newGame->id)->not->toBe($oldGame->id)
        ->and($newGame->settings['difficulty'])->toBe('hard')
        ->and($newGame->hero)->toBeNull()
        ->and(Game::query()->whereKey($oldGame->id)->exists())->toBeFalse()
        ->and(Hero::query()->exists())->toBeFalse();
});

it('does not allow a user to replace another users game', function () {
    $user = User::factory()->create();
    $anotherUser = User::factory()->create();

    $anotherGame = $anotherUser->game()->create();

    $this->actingAs($user);

    Livewire::test('pages::game.dashboard')
        ->set('difficulty', 'hard')
        ->call('createGame')
        ->assertRedirect(route('game.tavern'));

    expect($user->fresh()->game->settings['difficulty'])->toBe('hard')
        ->and($anotherUser->fresh()->game->id)->toBe($anotherGame->id);
});

it('creates a game with its complete world through the dashboard', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::game.dashboard')
        ->set('difficulty', 'hard')
        ->call('createGame')
        ->assertRedirect(route('game.tavern'));

    $game = $user->fresh()->game;

    expect($game)->not->toBeNull();

    expect($game->settings)->toMatchArray([
        'difficulty' => 'hard',
        'restore_health_after_battle' => true,
    ]);

    expect($game->targets()->count())->toBe(30);

    expect(
        TargetStage::query()
            ->whereHas('target', fn($query) => $query->where('game_id', $game->id))
            ->count()
    )->toBe(80);

    expect(
        Encounter::query()
            ->whereHas('targetStage.target', fn($query) => $query->where('game_id', $game->id))
            ->count()
    )->toBe(110);

    expect(
        EncounterEnemy::query()
            ->whereHas('encounter.targetStage.target', fn($query) => $query->where('game_id', $game->id))
            ->count()
    )->toBe(207);

    expect($game->quests()->count())->toBe(count(QuestCatalog::all()));

    expect(
        QuestObjective::query()
            ->whereHas('quest', fn($query) => $query->where('game_id', $game->id))
            ->count()
    )->toBe(
        collect(QuestCatalog::all())->sum(
            fn(array $quest) => count($quest['objectives'])
        )
    );

    expect($game->targets()->where('status', 'available')->count())->toBe(24);
    expect($game->targets()->where('status', 'locked')->count())->toBe(6);
});
