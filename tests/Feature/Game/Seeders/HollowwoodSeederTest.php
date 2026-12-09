<?php

use App\Models\EnemyTemplate;
use Database\Seeders\Game\Enemies\HollowwoodSeeder;

it('creates enemy templates for the Hollowwood', function () {
    $this->seed(HollowwoodSeeder::class);

    $enemies = EnemyTemplate::query()
        ->where('region_slug', 'hollowwood')
        ->get();

    expect($enemies)->toHaveCount(8)
        ->and($enemies->every(
            fn(EnemyTemplate $enemy) => $enemy->is_active
        ))->toBeTrue();
});

it('does not create duplicate enemy templates when seeded repeatedly', function () {
    $this->seed(HollowwoodSeeder::class);
    $firstCount = EnemyTemplate::count();

    $this->seed(HollowwoodSeeder::class);

    expect(EnemyTemplate::count())->toBe($firstCount);
});

it('updates existing enemy templates using their slug', function () {
    $this->seed(HollowwoodSeeder::class);

    $enemy = EnemyTemplate::query()
        ->where('region_slug', 'hollowwood')
        ->firstOrFail();

    $id = $enemy->id;

    $enemy->update([
        'name' => 'Modified Enemy Name',
    ]);

    $this->seed(HollowwoodSeeder::class);

    $enemy->refresh();

    expect($enemy->id)->toBe($id)
        ->and($enemy->name)->not->toBe('Modified Enemy Name');
});

it('preserves inactive enemy templates when seeding again', function () {
    $this->seed(HollowwoodSeeder::class);

    $enemy = EnemyTemplate::query()
        ->where('region_slug', 'hollowwood')
        ->firstOrFail();

    $enemy->update([
        'is_active' => false,
    ]);

    $this->seed(HollowwoodSeeder::class);

    expect($enemy->fresh())->not->toBeNull()
        ->and($enemy->fresh()->is_active)->toBeTrue();
});
