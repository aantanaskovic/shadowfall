<?php

use App\Models\Game;
use App\Models\Quest;
use App\Models\User;
use App\Support\Game\ReadyQuestCount;
use Illuminate\Support\Facades\Cache;

function createReadyQuestCountTestContext(): array
{
    $user = User::factory()->create();
    $game = $user->game()->create();

    $cacheKey = 'game:' . $game->id . ':ready-quest-count';

    return [$user, $game, $cacheKey];
}

it('calculates and caches the number of ready quests', function () {
    [$user, $game, $cacheKey] = createReadyQuestCountTestContext();

    Quest::factory()->for($game)->create([
        'status' => 'ready',
    ]);

    Quest::factory()->for($game)->create([
        'status' => 'ready',
    ]);

    Quest::factory()->for($game)->create([
        'status' => 'active',
    ]);

    $service = app(ReadyQuestCount::class);

    expect($service->get($game))->toBe(2)
        ->and(Cache::get($cacheKey))->toBe(2);
});

it('uses the cached value until it is refreshed', function () {
    [$user, $game, $cacheKey] = createReadyQuestCountTestContext();

    Quest::factory()->for($game)->create([
        'status' => 'ready',
    ]);

    $service = app(ReadyQuestCount::class);

    expect($service->get($game))->toBe(1);

    Quest::factory()->for($game)->create([
        'status' => 'ready',
    ]);

    expect($service->get($game))->toBe(1);
});

it('refreshes the cached ready quest count', function () {
    [$user, $game, $cacheKey] = createReadyQuestCountTestContext();

    Quest::factory()->for($game)->create([
        'status' => 'ready',
    ]);

    $service = app(ReadyQuestCount::class);

    expect($service->get($game))->toBe(1);

    Quest::factory()->for($game)->create([
        'status' => 'ready',
    ]);

    expect($service->refresh($game))->toBe(2)
        ->and(Cache::get($cacheKey))->toBe(2);
});

it('forgets the cached ready quest count', function () {
    [$user, $game, $cacheKey] = createReadyQuestCountTestContext();

    $service = app(ReadyQuestCount::class);

    $service->get($game);

    expect(Cache::has($cacheKey))->toBeTrue();

    $service->forget($game);

    expect(Cache::has($cacheKey))->toBeFalse();
});
