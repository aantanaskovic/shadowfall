<?php

use App\Actions\Game\GenerateGameWorld;
use App\Actions\Game\World\AdvanceWorldProgression;
use App\Models\Game;
use App\Models\Hero;
use App\Models\Target;
use App\Models\TargetStage;
use Database\Seeders\Game\EnemySeeder;

beforeEach(function (): void {
    app(EnemySeeder::class)->run();

    $game = Game::factory()->create();

    app(GenerateGameWorld::class)->handle($game);
});

function shadowfallTarget(Game $game, string $slug): Target
{
    return $game->targets()
        ->where('slug', $slug)
        ->firstOrFail();
}

function completeShadowfallTarget(Target $target): void
{
    $stages = $target->stages()
        ->with('encounters')
        ->orderBy('sort_order')
        ->get();

    foreach ($stages as $stage) {
        $stage->encounters()->update([
            'status' => 'completed',
        ]);

        $stage->update([
            'status' => 'completed',
        ]);
    }

    $lastStage = $stages->last();

    $lastEncounter = $lastStage->encounters()
        ->orderByDesc('sort_order')
        ->firstOrFail();

    app(AdvanceWorldProgression::class)->execute($lastEncounter);
}

it('does not complete a stage until all its encounters are completed', function () {
    $game = Game::query()->firstOrFail();
    $target = shadowfallTarget($game, 'forgotten-forest');

    /** @var TargetStage $stage */
    $stage = $target->stages()
        ->orderBy('sort_order')
        ->firstOrFail();

    $encounters = $stage->encounters()
        ->orderBy('sort_order')
        ->get();

    $firstEncounter = $encounters->first();

    $firstEncounter->update([
        'status' => 'completed',
    ]);

    app(AdvanceWorldProgression::class)->execute($firstEncounter);

    expect($stage->fresh()->status)->toBe('available')
        ->and($encounters->last()->fresh()->status)->toBe('available');
});

it('completes a stage and unlocks both encounters in the next stage', function () {
    $game = Game::query()->firstOrFail();
    $target = shadowfallTarget($game, 'forgotten-forest');

    $stages = $target->stages()
        ->orderBy('sort_order')
        ->get();

    $firstStage = $stages->first();
    $nextStage = $stages->get(1);

    $encounters = $firstStage->encounters()
        ->orderBy('sort_order')
        ->get();

    foreach ($encounters as $encounter) {
        $encounter->update([
            'status' => 'completed',
        ]);
    }

    app(AdvanceWorldProgression::class)->execute($encounters->last());

    expect($firstStage->fresh()->status)->toBe('completed')
        ->and($nextStage->fresh()->status)->toBe('available')
        ->and($nextStage->encounters()->where('status', 'available')->count())->toBe(1);
});

it('allows encounters in the same stage to be completed in any order', function () {
    $game = Game::query()->firstOrFail();
    $target = shadowfallTarget($game, 'forgotten-forest');

    /** @var TargetStage $stage */
    $stage = $target->stages()
        ->orderBy('sort_order')
        ->firstOrFail();

    $encounters = $stage->encounters()
        ->orderBy('sort_order')
        ->get();

    $secondEncounter = $encounters->last();
    $firstEncounter = $encounters->first();

    $secondEncounter->update([
        'status' => 'completed',
    ]);

    app(AdvanceWorldProgression::class)->execute($secondEncounter);

    expect($stage->fresh()->status)->toBe('available');

    $firstEncounter->update([
        'status' => 'completed',
    ]);

    app(AdvanceWorldProgression::class)->execute($firstEncounter);

    /** @var TargetStage $nextStage */
    $nextStage = $target->stages()
        ->orderBy('sort_order')
        ->skip(1)
        ->firstOrFail();

    expect($stage->fresh()->status)->toBe('completed')
        ->and($nextStage->fresh()->status)->toBe('available')
        ->and($nextStage->encounters()->where('status', 'available')->count())->toBe(1);
});

it('completes a target after all three stages are completed', function () {
    $game = Game::query()->firstOrFail();
    $target = shadowfallTarget($game, 'forgotten-forest');

    $stages = $target->stages()
        ->with('encounters')
        ->orderBy('sort_order')
        ->get();

    foreach ($stages->take(2) as $stage) {
        $stage->encounters()->update([
            'status' => 'completed',
        ]);

        $stage->update([
            'status' => 'completed',
        ]);
    }

    $lastStage = $stages->last();

    $lastEncounter = $lastStage->encounters->firstOrFail();

    $lastEncounter->update([
        'status' => 'completed',
    ]);

    app(AdvanceWorldProgression::class)->execute($lastEncounter);

    expect($target->fresh()->status)->toBe('completed');
});

it('unlocks a target regardless of display order', function () {
    $game = Game::query()->firstOrFail();

    $ashenQuarry = shadowfallTarget($game, 'ashen-quarry');
    $emberFields = shadowfallTarget($game, 'ember-fields');
    $obsidianRuins = shadowfallTarget($game, 'obsidian-ruins');
    $burningCitadel = shadowfallTarget($game, 'burning-citadel');

    $dragonsNest = shadowfallTarget($game, 'dragons-nest');
    $ancientDungeon = shadowfallTarget($game, 'ancient-dungeon');

    completeShadowfallTarget($burningCitadel);
    completeShadowfallTarget($obsidianRuins);
    completeShadowfallTarget($emberFields);

    expect($dragonsNest->fresh()->status)->toBe('locked');

    completeShadowfallTarget($ashenQuarry);

    expect($ancientDungeon->fresh()->status)->toBe('locked')
        ->and($dragonsNest->fresh()->status)->toBe('available');
});

it('keeps a target locked until all its target requirements are completed', function () {
    $game = Game::query()->firstOrFail();

    $ancientDungeon = shadowfallTarget($game, 'ancient-dungeon');

    $sunkenMarsh = shadowfallTarget($game, 'sunken-marsh');
    $floodedVillage = shadowfallTarget($game, 'flooded-village');
    $mireOfWhispers = shadowfallTarget($game, 'mire-of-whispers');
    $drownedCemetery = shadowfallTarget($game, 'drowned-cemetery');

    completeShadowfallTarget($sunkenMarsh);
    completeShadowfallTarget($floodedVillage);
    completeShadowfallTarget($mireOfWhispers);

    expect($ancientDungeon->fresh()->status)->toBe('locked');

    completeShadowfallTarget($drownedCemetery);

    expect($ancientDungeon->fresh()->status)->toBe('available');

    $firstStage = $ancientDungeon->stages()
        ->orderBy('sort_order')
        ->firstOrFail();

    expect($firstStage->status)->toBe('available')
        ->and($firstStage->encounters()->where('status', 'available')->count())->toBe(2)
        ->and($firstStage->encounters()->where('status', 'locked')->count())->toBe(0);
});

it('makes regular targets in the second region available independently', function () {
    $game = Game::query()->firstOrFail();

    $sunkenMarsh = shadowfallTarget($game, 'sunken-marsh');
    $floodedVillage = shadowfallTarget($game, 'flooded-village');
    $mireOfWhispers = shadowfallTarget($game, 'mire-of-whispers');
    $drownedCemetery = shadowfallTarget($game, 'drowned-cemetery');

    $ancientDungeon = shadowfallTarget($game, 'ancient-dungeon');

    expect($sunkenMarsh->status)->toBe('available')
        ->and($floodedVillage->status)->toBe('available')
        ->and($mireOfWhispers->status)->toBe('available')
        ->and($drownedCemetery->status)->toBe('available')
        ->and($ancientDungeon->status)->toBe('locked');
});

it('awards equipment in boss victory order regardless of region order', function () {
    $game = Game::query()->firstOrFail();
    $hero = Hero::factory()->for($game)->create();

    $bosses = [
        ['abandoned-mine', 'wardens-edge', null],
        ['bandit-fortress', 'wardens-edge', 'ironclad-armor'],
        ['crystal-caverns', 'dreadfang', 'ironclad-armor'],
        ['ancient-dungeon', 'dreadfang', 'dreadguard'],
    ];

    foreach ($bosses as [$slug, $expectedWeapon, $expectedArmor]) {
        completeShadowfallTarget(shadowfallTarget($game, $slug));

        $hero->refresh();

        expect($hero->getAttribute('equipped_weapon'))->toBe($expectedWeapon)
            ->and($hero->getAttribute('equipped_armor'))->toBe($expectedArmor);
    }
});

it('does not award equipment again when an already completed boss is processed', function () {
    $game = Game::query()->firstOrFail();
    $hero = Hero::factory()->for($game)->create();

    $firstBoss = shadowfallTarget($game, 'bandit-fortress');

    $lastStage = $firstBoss->stages()
        ->orderByDesc('sort_order')
        ->firstOrFail();

    $lastEncounter = $lastStage->encounters()
        ->orderByDesc('sort_order')
        ->firstOrFail();

    completeShadowfallTarget($firstBoss);
    completeShadowfallTarget(shadowfallTarget($game, 'ancient-dungeon'));

    app(AdvanceWorldProgression::class)->execute($lastEncounter);

    $hero->refresh();

    expect($hero->getAttribute('equipped_weapon'))->toBe('wardens-edge')
        ->and($hero->getAttribute('equipped_armor'))->toBe('ironclad-armor');
});

it('does not award progression equipment for the final boss', function () {
    $game = Game::query()->firstOrFail();
    $hero = Hero::factory()->for($game)->create();

    completeShadowfallTarget(shadowfallTarget($game, 'dragons-nest'));

    $hero->refresh();

    expect($hero->getAttribute('equipped_weapon'))->toBeNull()
        ->and($hero->getAttribute('equipped_armor'))->toBeNull();
});

it('increases maximum health by 20 percent and preserves the health percentage when awarding Dreadguard armor', function () {
    $game = Game::query()->firstOrFail();

    $hero = $game->hero()->create([
        'current_health' => 100,
        'max_health' => 100,
    ]);

    completeShadowfallTarget(shadowfallTarget($game, 'bandit-fortress'));
    completeShadowfallTarget(shadowfallTarget($game, 'ancient-dungeon'));
    completeShadowfallTarget(shadowfallTarget($game, 'crystal-caverns'));

    $hero->update([
        'current_health' => 50,
    ]);

    completeShadowfallTarget(shadowfallTarget($game, 'abandoned-mine'));

    $hero->refresh();

    expect($hero->equipped_armor)->toBe('dreadguard')
        ->and($hero->max_health)->toBe(120)
        ->and($hero->current_health)->toBe(60);
});

it('does not increase maximum health when awarding Ironclad armor', function () {
    $game = Game::query()->firstOrFail();

    $hero = $game->hero()->create([
        'current_health' => 50,
        'max_health' => 100,
    ]);

    completeShadowfallTarget(shadowfallTarget($game, 'bandit-fortress'));
    completeShadowfallTarget(shadowfallTarget($game, 'ancient-dungeon'));

    $hero->refresh();

    expect($hero->equipped_armor)->toBe('ironclad-armor')
        ->and($hero->max_health)->toBe(100)
        ->and($hero->current_health)->toBe(50);
});
