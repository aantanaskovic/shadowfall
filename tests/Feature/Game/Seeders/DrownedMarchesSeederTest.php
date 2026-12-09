<?php

use App\Models\EnemyTemplate;
use Database\Seeders\Game\Enemies\DrownedMarchesSeeder;

it('creates enemy templates for the Drowned Marches', function () {
    $this->seed(DrownedMarchesSeeder::class);

    $enemies = EnemyTemplate::query()
        ->where('region_slug', 'drowned-marches')
        ->get();

    expect($enemies)->toHaveCount(8)
        ->and($enemies->every(
            fn(EnemyTemplate $enemy) => $enemy->is_active
        ))->toBeTrue();
});

it('does not create duplicate enemy templates when seeded repeatedly', function () {
    $this->seed(DrownedMarchesSeeder::class);
    $firstCount = EnemyTemplate::count();

    $this->seed(DrownedMarchesSeeder::class);

    expect(EnemyTemplate::count())->toBe($firstCount);
});

it('updates existing enemy templates using their slug', function () {
    $this->seed(DrownedMarchesSeeder::class);

    $enemy = EnemyTemplate::query()
        ->where('region_slug', 'drowned-marches')
        ->firstOrFail();

    $id = $enemy->id;

    $enemy->update([
        'name' => 'Modified Enemy Name',
    ]);

    $this->seed(DrownedMarchesSeeder::class);

    $enemy->refresh();

    expect($enemy->id)->toBe($id)
        ->and($enemy->name)->not->toBe('Modified Enemy Name');
});

it('preserves inactive enemy templates when seeding again', function () {
    $this->seed(DrownedMarchesSeeder::class);

    $enemy = EnemyTemplate::query()
        ->where('region_slug', 'drowned-marches')
        ->firstOrFail();

    $enemy->update([
        'is_active' => false,
    ]);

    $this->seed(DrownedMarchesSeeder::class);

    expect($enemy->fresh())->not->toBeNull()
        ->and($enemy->fresh()->is_active)->toBeTrue();
});
