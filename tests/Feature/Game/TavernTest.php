<?php

use App\Models\Game;
use App\Models\Hero;
use App\Models\Quest;
use App\Models\QuestObjective;
use App\Models\User;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;

it('redirects guests to the login page', function () {
    $this->get(route('game.tavern'))
        ->assertRedirect(route('login'));
});

it('redirects a user without a game to the game dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('game.tavern'))
        ->assertRedirect(route('game.dashboard'));
});

it('displays the hero creation option when the game has no hero', function () {
    $user = User::factory()->create();

    $user->game()->create();

    $this->actingAs($user)
        ->get(route('game.tavern'))
        ->assertOk()
        ->assertSee('No Hero Yet')
        ->assertSee('Create Your Hero')
        ->assertSee(route('game.hero.create'));
});

it('displays the existing hero and its attributes', function () {
    $user = User::factory()->create();
    $game = $user->game()->create();

    Hero::factory()
        ->for($game)
        ->create([
            'name' => 'Arthas',
            'level' => 5,
            'current_health' => 75,
            'max_health' => 120,
            'attack' => 20,
            'defense' => 12,
            'experience' => 250,
            'gold' => 100,
        ]);

    $this->actingAs($user)
        ->get(route('game.tavern'))
        ->assertOk()
        ->assertSee('Arthas')
        ->assertSee('Level 5')
        ->assertSee('75')
        ->assertSee('120')
        ->assertSee('250')
        ->assertSee('20')
        ->assertSee('12')
        ->assertSee('100');
});

it('does not display the hero creation option when a hero already exists', function () {
    $user = User::factory()->create();
    $game = $user->game()->create();

    Hero::factory()->for($game)->create();

    $this->actingAs($user)
        ->get(route('game.tavern'))
        ->assertOk()
        ->assertDontSee('No Hero Yet')
        ->assertDontSee('Create Your Hero');
});

it('provides a link to the hero page when a hero exists', function () {
    $user = User::factory()->create();
    $game = $user->game()->create();

    Hero::factory()->for($game)->create();

    $this->actingAs($user)
        ->get(route('game.tavern'))
        ->assertOk()
        ->assertSee(route('game.hero'));
});

it('displays quests grouped by status in the correct order', function () {
    $user = User::factory()->create();
    $game = $user->game()->create();

    Quest::factory()->for($game)->create([
        'name' => 'Completed Quest',
        'status' => 'completed',
        'sort_order' => 1,
    ]);

    Quest::factory()->for($game)->create([
        'name' => 'Active Quest',
        'status' => 'active',
        'sort_order' => 2,
    ]);

    Quest::factory()->for($game)->create([
        'name' => 'Ready Quest',
        'status' => 'ready',
        'sort_order' => 3,
    ]);

    $this->actingAs($user)
        ->get(route('game.tavern'))
        ->assertOk()
        ->assertSee('Quest Board')
        ->assertSee('Ready to Claim')
        ->assertSee('In Progress')
        ->assertSee('Completed')
        ->assertSeeInOrder([
            'Ready Quest',
            'Active Quest',
            'Completed Quest',
        ])
        ->assertSee('Claim Reward');
});

it('displays quest objective progress', function () {
    $user = User::factory()->create();
    $game = $user->game()->create();

    $quest = Quest::factory()->for($game)->create([
        'name' => 'A Growing Threat',
        'status' => 'active',
    ]);

    QuestObjective::factory()->for($quest)->create([
        'type' => 'defeat_enemies',
        'required_quantity' => 10,
        'current_quantity' => 3,
    ]);

    $this->actingAs($user)
        ->get(route('game.tavern'))
        ->assertOk()
        ->assertSee('A Growing Threat')
        ->assertSee('3')
        ->assertSee('10');
});

it('provides an active claim action for ready quests', function () {
    $user = User::factory()->create();
    $game = $user->game()->create();

    Hero::factory()->for($game)->create();

    $quest = Quest::factory()->for($game)->create([
        'name' => 'First Steps',
        'status' => 'ready',
        'experience_reward' => 50,
        'gold_reward' => 25,
    ]);

    QuestObjective::factory()->for($quest)->create([
        'type' => 'complete_encounters',
        'required_quantity' => 5,
        'current_quantity' => 5,
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.tavern')
        ->assertSee('First Steps')
        ->assertSeeHtml('wire:click="claimQuest(' . $quest->id . ')"');
});

it('allows a ready quest to be claimed from the tavern', function () {
    $user = User::factory()->create();
    $game = $user->game()->create();

    $hero = Hero::factory()->for($game)->create([
        'experience' => 20,
        'gold' => 100,
    ]);

    $quest = Quest::factory()->for($game)->create([
        'name' => 'First Steps',
        'status' => 'ready',
        'experience_reward' => 50,
        'gold_reward' => 25,
    ]);

    QuestObjective::factory()->for($quest)->create([
        'type' => 'complete_encounters',
        'required_quantity' => 5,
        'current_quantity' => 5,
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.tavern')
        ->call('claimQuest', $quest->id)
        ->assertSee('Reward Acquired')
        ->assertSee('+50')
        ->assertSee('+25')
        ->assertSee('Your quest has been completed.')
        ->assertDispatched('quest-count-updated', count: 0);

    expect($quest->fresh()->status)->toBe('completed')
        ->and($quest->fresh()->claimed_at)->not->toBeNull()
        ->and($hero->fresh()->experience)->toBe(70)
        ->and($hero->fresh()->gold)->toBe(125);
});

it('does not provide a claim action for active quests', function () {
    $user = User::factory()->create();
    $game = $user->game()->create();

    Hero::factory()->for($game)->create();

    $quest = Quest::factory()->for($game)->create([
        'name' => 'A Growing Threat',
        'status' => 'active',
    ]);

    QuestObjective::factory()->for($quest)->create([
        'type' => 'defeat_enemies',
        'required_quantity' => 10,
        'current_quantity' => 3,
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.tavern')
        ->assertSee('A Growing Threat')
        ->assertDontSeeHtml('wire:click="claimQuest(' . $quest->id . ')"');
});

it('renders the confirmation modal in informational mode with a close action', function () {
    $html = Blade::render(
        '<x-game.confirmation-modal
            :show="true"
            eyebrow="Quest Reward"
            title="Quest Reward Claimed"
            close-action="closeClaimRewardModal"
        >
            You received 50 XP and 25 Gold.
        </x-game.confirmation-modal>'
    );

    expect($html)
        ->toContain('Quest Reward')
        ->toContain('Quest Reward Claimed')
        ->toContain('50 XP')
        ->toContain('25 Gold')
        ->toContain('wire:click="closeClaimRewardModal"')
        ->not->toContain('wire:click=""');
});

it('displays the number of ready quests in the tavern navigation', function () {
    $user = User::factory()->create();
    $game = $user->game()->create();

    Hero::factory()->for($game)->create();

    foreach (['First Steps', 'A Growing Threat'] as $name) {
        $quest = Quest::factory()->for($game)->create([
            'name' => $name,
            'status' => 'ready',
        ]);

        QuestObjective::factory()->for($quest)->create([
            'type' => 'complete_encounters',
            'required_quantity' => 5,
            'current_quantity' => 5,
        ]);
    }

    Quest::factory()->for($game)->create([
        'name' => 'A Hero Emerges',
        'status' => 'active',
    ]);

    $this->actingAs($user)
        ->get(route('game.tavern'))
        ->assertOk()
        ->assertSee('data-testid="tavern-ready-quests-count"', false)
        ->assertSee('2');
});

it('hides the ready quest badge when no quests are ready', function () {
    $user = User::factory()->create();
    $game = $user->game()->create();

    Hero::factory()->for($game)->create();

    Quest::factory()->for($game)->create([
        'name' => 'A Growing Threat',
        'status' => 'active',
    ]);

    $this->actingAs($user)
        ->get(route('game.tavern'))
        ->assertOk()
        ->assertSee('x-show="readyQuestCount > 0"', false);
});

it('displays the heroes currently equipped weapon', function () {
    $user = User::factory()->create();
    $game = $user->game()->create();

    $game->hero()->create([
        'name' => 'Aldric',
        'equipped_weapon' => 'soulreaper',
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.tavern')
        ->assertSee('Soulreaper');
});

it('displays the heroes currently equipped armor', function () {
    $user = User::factory()->create();
    $game = $user->game()->create();

    $game->hero()->create([
        'name' => 'Aldric',
        'equipped_armor' => 'aegis-of-eternity',
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.tavern')
        ->assertSee('Aegis of Eternity');
});

it('displays base attack with the equipped weapon bonus', function () {
    $user = User::factory()->create();
    $game = $user->game()->create();

    $game->hero()->create([
        'name' => 'Aldric',
        'attack' => 10,
        'equipped_weapon' => 'soulreaper',
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.tavern')
        ->assertSeeText('Attack')
        ->assertSeeText('10')
        ->assertSeeText('+10');
});

it('displays base defense with the equipped armor bonus', function () {
    $user = User::factory()->create();
    $game = $user->game()->create();

    $game->hero()->create([
        'name' => 'Aldric',
        'defense' => 5,
        'equipped_armor' => 'aegis-of-eternity',
    ]);

    Livewire::actingAs($user)
        ->test('pages::game.tavern')
        ->assertSeeText('Defense')
        ->assertSeeText('5')
        ->assertSeeText('+5');
});
