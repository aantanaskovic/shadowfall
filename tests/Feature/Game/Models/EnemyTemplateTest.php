<?php

use App\Models\EnemyTemplate;

it('stores an enemy template with its region and combat data', function () {
    $enemy = EnemyTemplate::create([
        'slug' => 'coast-bandit',
        'name' => 'Coast Bandit',
        'region_slug' => 'forsaken-coast',
        'max_health' => 45,
        'attack' => 8,
        'defense' => 3,
        'experience_reward' => 30,
        'gold_reward' => 12,
        'is_active' => true,
    ]);

    $enemy->refresh();

    expect($enemy->slug)->toBe('coast-bandit')
        ->and($enemy->name)->toBe('Coast Bandit')
        ->and($enemy->region_slug)->toBe('forsaken-coast')
        ->and($enemy->max_health)->toBe(45)
        ->and($enemy->attack)->toBe(8)
        ->and($enemy->defense)->toBe(3)
        ->and($enemy->experience_reward)->toBe(30)
        ->and($enemy->gold_reward)->toBe(12)
        ->and($enemy->is_active)->toBeTrue();
});

it('requires enemy template slugs to be unique', function () {
    EnemyTemplate::create([
        'slug' => 'coast-bandit',
        'name' => 'Coast Bandit',
        'region_slug' => 'forsaken-coast',
        'max_health' => 45,
        'attack' => 8,
        'defense' => 3,
    ]);

    expect(fn() => EnemyTemplate::create([
        'slug' => 'coast-bandit',
        'name' => 'Another Bandit',
        'region_slug' => 'forsaken-coast',
        'max_health' => 50,
        'attack' => 9,
        'defense' => 4,
    ]))->toThrow(\Illuminate\Database\QueryException::class);
});

it('stores enemy difficulty and combat configuration', function () {
    $enemy = EnemyTemplate::create([
        'slug' => 'reef-serpent',
        'name' => 'Reef Serpent',
        'region_slug' => 'forsaken-coast',
        'max_health' => 50,
        'attack' => 14,
        'defense' => 2,
        'experience_reward' => 45,
        'gold_reward' => 20,
        'edr' => 32,
        'edr_override' => 35,
        'boss_type' => 'normal',
        'behavior' => 'cunning',
        'abilities' => [
            [
                'key' => 'poison_bite',
                'type' => 'active',
                'effect' => 'damage_over_time',
            ],
        ],
    ]);

    expect($enemy->fresh()->edr)->toBe(32)
        ->and($enemy->fresh()->edr_override)->toBe(35)
        ->and($enemy->fresh()->boss_type)->toBe('normal')
        ->and($enemy->fresh()->behavior)->toBe('cunning')
        ->and($enemy->fresh()->abilities)->toBe([
            [
                'key' => 'poison_bite',
                'type' => 'active',
                'effect' => 'damage_over_time',
            ],
        ]);
});

it('uses default enemy difficulty and combat configuration', function () {
    $enemy = EnemyTemplate::create([
        'slug' => 'coastal-bandit',
        'name' => 'Coastal Bandit',
        'region_slug' => 'forsaken-coast',
        'max_health' => 35,
        'attack' => 7,
        'defense' => 2,
    ]);

    expect($enemy->fresh()->edr)->toBe(1)
        ->and($enemy->fresh()->edr_override)->toBeNull()
        ->and($enemy->fresh()->boss_type)->toBe('normal')
        ->and($enemy->fresh()->behavior)->toBe('aggressive')
        ->and($enemy->fresh()->abilities)->toBeNull();
});

it('uses the EDR override when calculating effective difficulty', function () {
    $enemy = EnemyTemplate::create([
        'slug' => 'reef-serpent',
        'name' => 'Reef Serpent',
        'region_slug' => 'forsaken-coast',
        'max_health' => 50,
        'attack' => 14,
        'defense' => 2,
        'edr' => 32,
        'edr_override' => 35,
    ]);

    expect($enemy->effective_edr)->toBe(35);

    $enemy->update([
        'edr_override' => null,
    ]);

    expect($enemy->fresh()->effective_edr)->toBe(32);
});
