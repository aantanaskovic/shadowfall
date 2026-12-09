<?php

use App\Models\Encounter;
use App\Models\EncounterEnemy;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

it('belongs to an encounter', function () {
    $encounter = Encounter::factory()->create();
    $enemy = EncounterEnemy::factory()->for($encounter)->create();

    expect($enemy->encounter->is($encounter))->toBeTrue();
});

it('initializes current health from maximum health', function () {
    $enemy = EncounterEnemy::factory()->create([
        'max_health' => 75,
    ]);

    expect($enemy->current_health)->toBe(75);
});

it('stores an enemy snapshot independently of its catalog definition', function () {
    $enemy = EncounterEnemy::factory()->create([
        'enemy_key' => 'cave-goblin',
        'name' => 'Cave Goblin',
        'max_health' => 30,
        'current_health' => 18,
        'attack' => 6,
        'defense' => 2,
    ]);

    expect($enemy->only([
        'enemy_key',
        'name',
        'max_health',
        'current_health',
        'attack',
        'defense',
    ]))->toMatchArray([
        'enemy_key' => 'cave-goblin',
        'name' => 'Cave Goblin',
        'max_health' => 30,
        'current_health' => 18,
        'attack' => 6,
        'defense' => 2,
    ]);
});

it('uses the alive status by default', function () {
    $enemy = EncounterEnemy::factory()->create();

    expect($enemy->status)->toBe('alive');
});

it('allows current health and status to be updated independently', function () {
    $enemy = EncounterEnemy::factory()->create();

    $enemy->update([
        'current_health' => 0,
        'status' => 'defeated',
    ]);

    expect($enemy->fresh()->current_health)->toBe(0)
        ->and($enemy->fresh()->status)->toBe('defeated');
});

it('has an optional enemy template reference', function () {
    $column = collect(Schema::getColumns('encounter_enemies'))
        ->firstWhere('name', 'enemy_template_id');

    expect($column)->not->toBeNull()
        ->and($column['nullable'])->toBeTrue();
});

it('belongs to an enemy template', function () {
    $enemy = new EncounterEnemy();

    expect($enemy->enemyTemplate())
        ->toBeInstanceOf(BelongsTo::class);
});

it('stores combat configuration as an independent enemy snapshot', function () {
    $enemy = EncounterEnemy::factory()->create([
        'edr' => 32,
        'boss_type' => 'normal',
        'behavior' => 'cunning',
        'abilities' => [
            [
                'key' => 'poison_bite',
                'type' => 'active',
                'effect' => 'damage_over_time',
                'parameters' => [
                    'damage' => 4,
                    'duration' => 3,
                    'chance' => 30,
                ],
            ],
        ],
    ]);

    expect($enemy->fresh()->edr)->toBe(32)
        ->and($enemy->fresh()->boss_type)->toBe('normal')
        ->and($enemy->fresh()->behavior)->toBe('cunning')
        ->and($enemy->fresh()->abilities)->toBe([
            [
                'key' => 'poison_bite',
                'type' => 'active',
                'effect' => 'damage_over_time',
                'parameters' => [
                    'damage' => 4,
                    'duration' => 3,
                    'chance' => 30,
                ],
            ],
        ]);
});

it('uses default combat configuration for an enemy snapshot', function () {
    $enemy = EncounterEnemy::factory()->create();

    expect($enemy->fresh()->edr)->toBe(1)
        ->and($enemy->fresh()->boss_type)->toBe('normal')
        ->and($enemy->fresh()->behavior)->toBe('aggressive')
        ->and($enemy->fresh()->abilities)->toBeNull();
});
