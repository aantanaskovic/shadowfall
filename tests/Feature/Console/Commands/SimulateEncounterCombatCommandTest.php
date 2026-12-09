<?php

use App\Models\Encounter;
use App\Models\Game;
use App\Models\Target;
use Database\Seeders\Game\EnemySeeder;

beforeEach(function () {
    $this->seed(EnemySeeder::class);
});

it('simulates all generated encounters against every hero profile', function () {
    $this->artisan('game:simulate-encounters', [
        '--iterations' => 1,
    ])
        ->expectsOutputToContain('Early')
        ->expectsOutputToContain('Mid')
        ->expectsOutputToContain('Late')
        ->expectsOutputToContain('Combat simulations completed.')
        ->assertSuccessful();
});

it('does not persist temporary game world data after simulation', function () {
    $gameCountBefore = Game::count();
    $targetCountBefore = Target::count();
    $encounterCountBefore = Encounter::count();

    $this->artisan('game:simulate-encounters', [
        '--iterations' => 1,
    ])->assertSuccessful();

    expect(Game::count())->toBe($gameCountBefore)
        ->and(Target::count())->toBe($targetCountBefore)
        ->and(Encounter::count())->toBe($encounterCountBefore);
});

it('rejects an iteration count below one', function () {
    $this->artisan('game:simulate-encounters', [
        '--iterations' => 0,
    ])->assertFailed();
});
