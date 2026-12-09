<?php

use App\Models\EnemyTemplate;
use Database\Seeders\Game\EnemySeeder;

it('creates all enemy templates across the five regions', function () {
    $this->seed(EnemySeeder::class);

    expect(EnemyTemplate::count())->toBe(40)
        ->and(EnemyTemplate::query()->where('region_slug', 'forsaken-coast')->count())->toBe(8)
        ->and(EnemyTemplate::query()->where('region_slug', 'drowned-marches')->count())->toBe(8)
        ->and(EnemyTemplate::query()->where('region_slug', 'hollowwood')->count())->toBe(8)
        ->and(EnemyTemplate::query()->where('region_slug', 'cursed-highlands')->count())->toBe(8)
        ->and(EnemyTemplate::query()->where('region_slug', 'ashen-dominion')->count())->toBe(8);
});

it('does not create duplicate enemy templates when seeded repeatedly', function () {
    $this->seed(EnemySeeder::class);
    $firstCount = EnemyTemplate::count();

    $this->seed(EnemySeeder::class);

    expect(EnemyTemplate::count())->toBe($firstCount);
});

it('preserves inactive enemy templates when seeded again', function () {
    $this->seed(EnemySeeder::class);

    $enemy = EnemyTemplate::query()->firstOrFail();

    $enemy->update([
        'is_active' => false,
    ]);

    $this->seed(EnemySeeder::class);

    expect($enemy->fresh())->not->toBeNull()
        ->and($enemy->fresh()->is_active)->toBeTrue();
});

it('seeds enemy templates through the database seeder', function () {
    $this->seed();

    expect(EnemyTemplate::count())->toBe(40);
});
