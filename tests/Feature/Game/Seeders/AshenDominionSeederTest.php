<?php

use App\Models\EnemyTemplate;
use Database\Seeders\Game\Enemies\AshenDominionSeeder;

it('creates enemy templates for the Ashen Dominion', function () {
    $this->seed(AshenDominionSeeder::class);

    $enemies = EnemyTemplate::query()
        ->where('region_slug', 'ashen-dominion')
        ->get();

    expect($enemies)->toHaveCount(8)
        ->and($enemies->every(
            fn(EnemyTemplate $enemy) => $enemy->is_active
        ))->toBeTrue();
});

it('does not create duplicate enemy templates when seeded repeatedly', function () {
    $this->seed(AshenDominionSeeder::class);
    $firstCount = EnemyTemplate::count();

    $this->seed(AshenDominionSeeder::class);

    expect(EnemyTemplate::count())->toBe($firstCount);
});

it('updates existing enemy templates using their slug', function () {
    $this->seed(AshenDominionSeeder::class);

    $enemy = EnemyTemplate::query()
        ->where('region_slug', 'ashen-dominion')
        ->firstOrFail();

    $id = $enemy->id;

    $enemy->update([
        'name' => 'Modified Enemy Name',
    ]);

    $this->seed(AshenDominionSeeder::class);

    $enemy->refresh();

    expect($enemy->id)->toBe($id)
        ->and($enemy->name)->not->toBe('Modified Enemy Name');
});

it('preserves inactive enemy templates when seeding again', function () {
    $this->seed(AshenDominionSeeder::class);

    $enemy = EnemyTemplate::query()
        ->where('region_slug', 'ashen-dominion')
        ->firstOrFail();

    $enemy->update([
        'is_active' => false,
    ]);

    $this->seed(AshenDominionSeeder::class);

    expect($enemy->fresh())->not->toBeNull()
        ->and($enemy->fresh()->is_active)->toBeTrue();
});
