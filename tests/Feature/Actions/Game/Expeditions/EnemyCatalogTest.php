<?php

use App\Actions\Game\Expeditions\EnemyCatalog;

it('provides three distinct cave enemies with combat stats and rewards', function () {
    $enemies = app(EnemyCatalog::class)->all();

    expect($enemies)->toHaveCount(3)
        ->and(collect($enemies)->pluck('name')->unique()->count())->toBe(3);

    foreach ($enemies as $enemy) {
        expect($enemy)->toHaveKeys([
            'name',
            'current_health',
            'max_health',
            'attack',
            'defense',
            'experience_reward',
            'gold_reward',
        ]);

        expect($enemy['current_health'])->toBe($enemy['max_health'])
            ->and($enemy['max_health'])->toBeGreaterThan(0)
            ->and($enemy['attack'])->toBeGreaterThan(0)
            ->and($enemy['defense'])->toBeGreaterThanOrEqual(0)
            ->and($enemy['experience_reward'])->toBeGreaterThan(0)
            ->and($enemy['gold_reward'])->toBeGreaterThan(0);
    }
});

it('includes the existing cave goblin with its established stats and rewards', function () {
    $enemies = app(EnemyCatalog::class)->all();

    $goblin = collect($enemies)->firstWhere('name', 'Cave Goblin');

    expect($goblin)->not->toBeNull()
        ->and($goblin['max_health'])->toBe(30)
        ->and($goblin['attack'])->toBe(6)
        ->and($goblin['defense'])->toBe(2)
        ->and($goblin['experience_reward'])->toBe(25)
        ->and($goblin['gold_reward'])->toBe(10);
});

it('selects an enemy from the available catalog', function () {
    $catalog = app(EnemyCatalog::class);

    $enemy = $catalog->random();

    expect($enemy)->toBeIn($catalog->all());
});
