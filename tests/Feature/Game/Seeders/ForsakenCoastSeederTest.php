<?php

use App\Models\EnemyTemplate;
use Database\Seeders\Game\Enemies\ForsakenCoastSeeder;

it('creates enemy templates for the Forsaken Coast', function () {
    $this->seed(ForsakenCoastSeeder::class);

    $enemies = EnemyTemplate::query()
        ->where('region_slug', 'forsaken-coast')
        ->get();

    expect($enemies)->not->toBeEmpty()
        ->and($enemies->every(
            fn(EnemyTemplate $enemy) => $enemy->is_active
        ))->toBeTrue();
});

it('does not create duplicate enemy templates when seeded repeatedly', function () {
    $this->seed(ForsakenCoastSeeder::class);
    $firstCount = EnemyTemplate::count();

    $this->seed(ForsakenCoastSeeder::class);

    expect(EnemyTemplate::count())->toBe($firstCount);
});

it('updates existing enemy templates using their slug', function () {
    $this->seed(ForsakenCoastSeeder::class);

    $enemy = EnemyTemplate::query()
        ->where('region_slug', 'forsaken-coast')
        ->firstOrFail();

    $id = $enemy->id;

    $enemy->update([
        'name' => 'Modified Enemy Name',
    ]);

    $this->seed(ForsakenCoastSeeder::class);

    $enemy->refresh();

    expect($enemy->id)->toBe($id)
        ->and($enemy->name)->not->toBe('Modified Enemy Name');
});

it('preserves inactive enemy templates when seeded again', function () {
    $this->seed(ForsakenCoastSeeder::class);

    $enemy = EnemyTemplate::query()
        ->where('region_slug', 'forsaken-coast')
        ->firstOrFail();

    $enemy->update([
        'is_active' => false,
    ]);

    $this->seed(ForsakenCoastSeeder::class);

    expect($enemy->fresh())->not->toBeNull()
        ->and($enemy->fresh()->is_active)->toBeTrue();
});
