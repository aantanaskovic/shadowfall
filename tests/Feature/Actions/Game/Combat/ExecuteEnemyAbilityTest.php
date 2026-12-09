<?php

use App\Actions\Game\Combat\CalculateEffectiveStat;
use App\Actions\Game\Combat\ExecuteEnemyAbility;
use App\Models\EncounterEnemy;
use App\Models\Hero;

function damagingAbility(array $overrides = []): array
{
    return array_replace([
        'key' => 'heavy_strike',
        'name' => 'Heavy Strike',
        'type' => 'active',
        'description' => 'A powerful attack.',
        'effect' => 'damage',
        'parameters' => [
            'multiplier' => 2,
        ],
        'trigger' => [
            'type' => 'always',
        ],
        'priority' => 10,
        'chance' => 100,
        'cooldown' => 3,
    ], $overrides);
}

it('deals damage to the hero using the ability multiplier', function () {
    $enemy = EncounterEnemy::factory()->create([
        'attack' => 10,
    ]);

    $hero = Hero::factory()->create([
        'current_health' => 100,
        'max_health' => 100,
        'defense' => 5,
    ]);

    $damage = app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility(),
    );

    expect($damage)->toBe(15)
        ->and($hero->fresh()->current_health)->toBe(85);
});

it('does not reduce hero health below zero', function () {
    $enemy = EncounterEnemy::factory()->create([
        'attack' => 100,
    ]);

    $hero = Hero::factory()->create([
        'current_health' => 10,
        'max_health' => 100,
        'defense' => 0,
    ]);

    app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility(),
    );

    expect($hero->fresh()->current_health)->toBe(0);
});

it('sets the ability cooldown after execution', function () {
    $enemy = EncounterEnemy::factory()->create();

    $hero = Hero::factory()->create([
        'current_health' => 100,
        'max_health' => 100,
    ]);

    app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility([
            'cooldown' => 3,
        ]),
    );

    expect($enemy->fresh()->ability_state['cooldowns']['heavy_strike'])
        ->toBe(3);
});

it('preserves existing cooldowns when setting a new cooldown', function () {
    $enemy = EncounterEnemy::factory()->create([
        'ability_state' => [
            'cooldowns' => [
                'quick_strike' => 2,
            ],
            'active_effects' => [],
        ],
    ]);

    $hero = Hero::factory()->create([
        'current_health' => 100,
        'max_health' => 100,
    ]);

    app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility(),
    );

    expect($enemy->fresh()->ability_state['cooldowns'])->toBe([
        'quick_strike' => 2,
        'heavy_strike' => 3,
    ]);
});

it('applies a damage over time effect to the hero', function () {
    $enemy = EncounterEnemy::factory()->create([
        'enemy_key' => 'mire_witch',
    ]);

    $hero = Hero::factory()->create([
        'current_health' => 100,
        'max_health' => 100,
    ]);

    $ability = damagingAbility([
        'key' => 'poison_cloud',
        'effect' => 'damage_over_time',
        'parameters' => [
            'amount' => 8,
            'duration' => 3,
        ],
        'cooldown' => 4,
    ]);

    $damage = app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        $ability,
    );

    expect($damage)->toBe(0)
        ->and($hero->fresh()->current_health)->toBe(100)
        ->and($hero->fresh()->ability_state['active_effects'])->toBe([
            [
                'key' => 'poison_cloud',
                'type' => 'damage_over_time',
                'amount' => 8,
                'duration' => 3,
                'source' => 'mire_witch',
            ],
        ]);
});

it('preserves existing active effects when applying damage over time', function () {
    $enemy = EncounterEnemy::factory()->create([
        'enemy_key' => 'mire_witch',
    ]);

    $hero = Hero::factory()->create([
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'attack_reduction',
                    'type' => 'debuff',
                    'stat' => 'attack',
                    'amount' => 5,
                    'duration' => 2,
                    'source' => 'mire_witch',
                ],
            ],
        ],
    ]);

    app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility([
            'key' => 'poison_cloud',
            'effect' => 'damage_over_time',
            'parameters' => [
                'amount' => 8,
                'duration' => 3,
            ],
        ]),
    );

    expect($hero->fresh()->ability_state['active_effects'])->toHaveCount(2)
        ->and($hero->fresh()->ability_state['active_effects'][0]['key'])
        ->toBe('attack_reduction')
        ->and($hero->fresh()->ability_state['active_effects'][1]['key'])
        ->toBe('poison_cloud');
});

it('sets the cooldown after applying damage over time', function () {
    $enemy = EncounterEnemy::factory()->create();

    $hero = Hero::factory()->create();

    app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility([
            'key' => 'poison_cloud',
            'effect' => 'damage_over_time',
            'parameters' => [
                'amount' => 8,
                'duration' => 3,
            ],
            'cooldown' => 4,
        ]),
    );

    expect($enemy->fresh()->ability_state['cooldowns']['poison_cloud'])
        ->toBe(4);
});

it('applies an attack debuff to the hero', function () {
    $enemy = EncounterEnemy::factory()->create([
        'enemy_key' => 'mire_witch',
    ]);

    $hero = Hero::factory()->create([
        'attack' => 20,
        'defense' => 10,
    ]);

    $damage = app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility([
            'key' => 'weaken',
            'effect' => 'debuff',
            'parameters' => [
                'stat' => 'attack',
                'amount' => 5,
                'duration' => 3,
            ],
        ]),
    );

    expect($damage)->toBe(0)
        ->and($hero->fresh()->attack)->toBe(20)
        ->and($hero->fresh()->ability_state['active_effects'])->toBe([
            [
                'key' => 'weaken',
                'type' => 'debuff',
                'stat' => 'attack',
                'amount' => 5,
                'duration' => 3,
                'source' => 'mire_witch',
            ],
        ]);
});

it('applies a defense debuff to the hero', function () {
    $enemy = EncounterEnemy::factory()->create([
        'enemy_key' => 'mire_witch',
    ]);

    $hero = Hero::factory()->create([
        'defense' => 10,
    ]);

    app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility([
            'key' => 'armor_break',
            'effect' => 'debuff',
            'parameters' => [
                'stat' => 'defense',
                'amount' => 4,
                'duration' => 2,
            ],
        ]),
    );

    expect($hero->fresh()->defense)->toBe(10)
        ->and($hero->fresh()->ability_state['active_effects'])->toBe([
            [
                'key' => 'armor_break',
                'type' => 'debuff',
                'stat' => 'defense',
                'amount' => 4,
                'duration' => 2,
                'source' => 'mire_witch',
            ],
        ]);
});

it('preserves existing active effects when applying a debuff', function () {
    $enemy = EncounterEnemy::factory()->create([
        'enemy_key' => 'mire_witch',
    ]);

    $hero = Hero::factory()->create([
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'poison_cloud',
                    'type' => 'damage_over_time',
                    'amount' => 8,
                    'duration' => 2,
                    'source' => 'mire_witch',
                ],
            ],
        ],
    ]);

    app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility([
            'key' => 'weaken',
            'effect' => 'debuff',
            'parameters' => [
                'stat' => 'attack',
                'amount' => 5,
                'duration' => 3,
            ],
        ]),
    );

    expect($hero->fresh()->ability_state['active_effects'])->toHaveCount(2)
        ->and($hero->fresh()->ability_state['active_effects'][1]['key'])
        ->toBe('weaken');
});

it('sets the cooldown after applying a debuff', function () {
    $enemy = EncounterEnemy::factory()->create();

    $hero = Hero::factory()->create();

    app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility([
            'key' => 'weaken',
            'effect' => 'debuff',
            'parameters' => [
                'stat' => 'attack',
                'amount' => 5,
                'duration' => 3,
            ],
            'cooldown' => 4,
        ]),
    );

    expect($enemy->fresh()->ability_state['cooldowns']['weaken'])
        ->toBe(4);
});

it('uses the enemy effective attack when dealing ability damage', function () {
    $enemy = EncounterEnemy::factory()->create([
        'attack' => 20,
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'weaken',
                    'type' => 'debuff',
                    'stat' => 'attack',
                    'amount' => 5,
                    'duration' => 2,
                    'source' => 'mire_witch',
                ],
            ],
        ],
    ]);

    $hero = Hero::factory()->create([
        'current_health' => 100,
        'max_health' => 100,
        'defense' => 5,
    ]);

    $damage = app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility(),
    );

    expect($damage)->toBe(25)
        ->and($hero->fresh()->current_health)->toBe(75);
});

it('uses the hero effective defense when receiving ability damage', function () {
    $enemy = EncounterEnemy::factory()->create([
        'attack' => 10,
    ]);

    $hero = Hero::factory()->create([
        'current_health' => 100,
        'max_health' => 100,
        'defense' => 10,
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'armor_break',
                    'type' => 'debuff',
                    'stat' => 'defense',
                    'amount' => 5,
                    'duration' => 2,
                    'source' => 'mire_witch',
                ],
            ],
        ],
    ]);

    $damage = app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility(),
    );

    expect($damage)->toBe(15)
        ->and($hero->fresh()->current_health)->toBe(85);
});

it('uses stacked attack debuffs when calculating ability damage', function () {
    $enemy = EncounterEnemy::factory()->create([
        'attack' => 20,
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'weaken',
                    'type' => 'debuff',
                    'stat' => 'attack',
                    'amount' => 5,
                    'duration' => 2,
                    'source' => 'mire_witch',
                ],
                [
                    'key' => 'curse',
                    'type' => 'debuff',
                    'stat' => 'attack',
                    'amount' => 3,
                    'duration' => 2,
                    'source' => 'cursed_warlock',
                ],
            ],
        ],
    ]);

    $hero = Hero::factory()->create([
        'current_health' => 100,
        'max_health' => 100,
        'defense' => 5,
    ]);

    $damage = app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility(),
    );

    expect($damage)->toBe(19)
        ->and($hero->fresh()->current_health)->toBe(81);
});

it('does not modify base combat stats when calculating ability damage with debuffs', function () {
    $enemy = EncounterEnemy::factory()->create([
        'attack' => 20,
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'weaken',
                    'type' => 'debuff',
                    'stat' => 'attack',
                    'amount' => 5,
                    'duration' => 2,
                    'source' => 'mire_witch',
                ],
            ],
        ],
    ]);

    $hero = Hero::factory()->create([
        'current_health' => 100,
        'max_health' => 100,
        'defense' => 10,
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'armor_break',
                    'type' => 'debuff',
                    'stat' => 'defense',
                    'amount' => 5,
                    'duration' => 2,
                    'source' => 'mire_witch',
                ],
            ],
        ],
    ]);

    app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility(),
    );

    expect($enemy->fresh()->attack)->toBe(20)
        ->and($hero->fresh()->defense)->toBe(10);
});

it('heals the enemy by the configured amount', function () {
    $enemy = EncounterEnemy::factory()->create([
        'current_health' => 50,
        'max_health' => 100,
    ]);

    $hero = Hero::factory()->create();

    $damage = app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility([
            'key' => 'healing_light',
            'effect' => 'heal',
            'parameters' => [
                'amount' => 30,
            ],
            'cooldown' => 3,
        ]),
    );

    expect($damage)->toBe(0)
        ->and($enemy->fresh()->current_health)->toBe(80);
});

it('does not heal the enemy above maximum health', function () {
    $enemy = EncounterEnemy::factory()->create([
        'current_health' => 90,
        'max_health' => 100,
    ]);

    $hero = Hero::factory()->create();

    app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility([
            'key' => 'healing_light',
            'effect' => 'heal',
            'parameters' => [
                'amount' => 30,
            ],
        ]),
    );

    expect($enemy->fresh()->current_health)->toBe(100);
});

it('heals the enemy when its health is low', function () {
    $enemy = EncounterEnemy::factory()->create([
        'current_health' => 1,
        'max_health' => 100,
    ]);

    $hero = Hero::factory()->create();

    app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility([
            'key' => 'healing_light',
            'effect' => 'heal',
            'parameters' => [
                'amount' => 30,
            ],
        ]),
    );

    expect($enemy->fresh()->current_health)->toBe(31);
});

it('does not modify the enemy maximum health when healing', function () {
    $enemy = EncounterEnemy::factory()->create([
        'current_health' => 50,
        'max_health' => 100,
    ]);

    $hero = Hero::factory()->create();

    app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility([
            'key' => 'healing_light',
            'effect' => 'heal',
            'parameters' => [
                'amount' => 30,
            ],
        ]),
    );

    expect($enemy->fresh()->max_health)->toBe(100);
});

it('sets the ability cooldown after healing', function () {
    $enemy = EncounterEnemy::factory()->create();

    $hero = Hero::factory()->create([
        'current_health' => 50,
        'max_health' => 100,
    ]);

    app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility([
            'key' => 'healing_light',
            'effect' => 'heal',
            'parameters' => [
                'amount' => 30,
            ],
            'cooldown' => 4,
        ]),
    );

    expect($enemy->fresh()->ability_state['cooldowns']['healing_light'])
        ->toBe(4);
});

it('heals the enemy based on damage dealt through lifesteal', function () {
    $enemy = EncounterEnemy::factory()->create([
        'attack' => 10,
        'current_health' => 30,
        'max_health' => 100,
    ]);

    $hero = Hero::factory()->create([
        'current_health' => 100,
        'max_health' => 100,
        'defense' => 5,
    ]);

    $damage = app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility([
            'key' => 'vampiric_strike',
            'effect' => 'lifesteal',
            'parameters' => [
                'percentage' => 50,
            ],
        ]),
    );

    expect($damage)->toBe(5)
        ->and($hero->fresh()->current_health)->toBe(95)
        ->and($enemy->fresh()->current_health)->toBe(32);
});

it('calculates lifesteal using the configured percentage', function () {
    $enemy = EncounterEnemy::factory()->create([
        'attack' => 10,
        'current_health' => 30,
        'max_health' => 100,
    ]);

    $hero = Hero::factory()->create([
        'current_health' => 100,
        'max_health' => 100,
        'defense' => 5,
    ]);

    app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility([
            'key' => 'vampiric_strike',
            'effect' => 'lifesteal',
            'parameters' => [
                'percentage' => 25,
            ],
        ]),
    );

    expect($enemy->fresh()->current_health)->toBe(31);
});

it('does not heal the enemy above maximum health through lifesteal', function () {
    $enemy = EncounterEnemy::factory()->create([
        'attack' => 10,
        'current_health' => 95,
        'max_health' => 100,
    ]);

    $hero = Hero::factory()->create([
        'current_health' => 100,
        'max_health' => 100,
        'defense' => 5,
    ]);

    app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility([
            'key' => 'vampiric_strike',
            'effect' => 'lifesteal',
            'parameters' => [
                'percentage' => 100,
            ],
        ]),
    );

    expect($enemy->fresh()->current_health)->toBe(100);
});

it('does not modify the enemy maximum health through lifesteal', function () {
    $enemy = EncounterEnemy::factory()->create([
        'attack' => 10,
        'current_health' => 30,
        'max_health' => 100,
    ]);

    $hero = Hero::factory()->create([
        'current_health' => 100,
        'max_health' => 100,
        'defense' => 5,
    ]);

    app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility([
            'key' => 'vampiric_strike',
            'effect' => 'lifesteal',
            'parameters' => [
                'percentage' => 50,
            ],
        ]),
    );

    expect($enemy->fresh()->max_health)->toBe(100);
});

it('sets the ability cooldown after lifesteal', function () {
    $enemy = EncounterEnemy::factory()->create([
        'attack' => 10,
        'current_health' => 30,
        'max_health' => 100,
    ]);

    $hero = Hero::factory()->create([
        'current_health' => 100,
        'max_health' => 100,
        'defense' => 5,
    ]);

    app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility([
            'key' => 'vampiric_strike',
            'effect' => 'lifesteal',
            'parameters' => [
                'percentage' => 50,
            ],
            'cooldown' => 4,
        ]),
    );

    expect($enemy->fresh()->ability_state['cooldowns']['vampiric_strike'])
        ->toBe(4);
});

it('applies a stun effect to the hero', function () {
    $enemy = EncounterEnemy::factory()->create([
        'enemy_key' => 'frostbound_knight',
    ]);

    $hero = Hero::factory()->create([
        'current_health' => 100,
        'max_health' => 100,
    ]);

    $damage = app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility([
            'key' => 'shield_bash',
            'effect' => 'control',
            'parameters' => [
                'type' => 'stun',
                'duration' => 2,
            ],
        ]),
    );

    expect($damage)->toBe(0)
        ->and($hero->fresh()->ability_state['active_effects'])->toBe([
            [
                'key' => 'shield_bash',
                'type' => 'control',
                'control_type' => 'stun',
                'duration' => 2,
                'source' => 'frostbound_knight',
            ],
        ]);
});

it('does not damage the hero when applying stun', function () {
    $enemy = EncounterEnemy::factory()->create();

    $hero = Hero::factory()->create([
        'current_health' => 75,
        'max_health' => 100,
    ]);

    app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility([
            'key' => 'shield_bash',
            'effect' => 'control',
            'parameters' => [
                'type' => 'stun',
                'duration' => 2,
            ],
        ]),
    );

    expect($hero->fresh()->current_health)->toBe(75);
});

it('preserves existing active effects when applying stun', function () {
    $enemy = EncounterEnemy::factory()->create([
        'enemy_key' => 'frostbound_knight',
    ]);

    $hero = Hero::factory()->create([
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'poison_cloud',
                    'type' => 'damage_over_time',
                    'amount' => 8,
                    'duration' => 2,
                    'source' => 'mire_witch',
                ],
            ],
        ],
    ]);

    app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility([
            'key' => 'shield_bash',
            'effect' => 'control',
            'parameters' => [
                'type' => 'stun',
                'duration' => 2,
            ],
        ]),
    );

    expect($hero->fresh()->ability_state['active_effects'])->toHaveCount(2)
        ->and($hero->fresh()->ability_state['active_effects'][0]['key'])
        ->toBe('poison_cloud')
        ->and($hero->fresh()->ability_state['active_effects'][1]['key'])
        ->toBe('shield_bash');
});

it('refreshes the duration when the same stun is applied again', function () {
    $enemy = EncounterEnemy::factory()->create([
        'enemy_key' => 'frostbound_knight',
    ]);

    $hero = Hero::factory()->create([
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'shield_bash',
                    'type' => 'control',
                    'control_type' => 'stun',
                    'duration' => 1,
                    'source' => 'frostbound_knight',
                ],
            ],
        ],
    ]);

    app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility([
            'key' => 'shield_bash',
            'effect' => 'control',
            'parameters' => [
                'type' => 'stun',
                'duration' => 3,
            ],
        ]),
    );

    expect($hero->fresh()->ability_state['active_effects'])->toBe([
        [
            'key' => 'shield_bash',
            'type' => 'control',
            'control_type' => 'stun',
            'duration' => 3,
            'source' => 'frostbound_knight',
        ],
    ]);
});

it('sets the ability cooldown after applying stun', function () {
    $enemy = EncounterEnemy::factory()->create();

    $hero = Hero::factory()->create();

    app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility([
            'key' => 'shield_bash',
            'effect' => 'control',
            'parameters' => [
                'type' => 'stun',
                'duration' => 2,
            ],
            'cooldown' => 4,
        ]),
    );

    expect($enemy->fresh()->ability_state['cooldowns']['shield_bash'])
        ->toBe(4);
});

it('does not deal negative damage when effective attack is zero', function () {
    $enemy = EncounterEnemy::factory()->create([
        'attack' => 5,
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'weaken',
                    'type' => 'debuff',
                    'stat' => 'attack',
                    'amount' => 10,
                    'duration' => 2,
                    'source' => 'mire_witch',
                ],
            ],
        ],
    ]);

    $hero = Hero::factory()->create([
        'current_health' => 100,
        'max_health' => 100,
        'defense' => 0,
    ]);

    $damage = app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility(),
    );

    expect($damage)->toBe(0)
        ->and($hero->fresh()->current_health)->toBe(100);
});

it('does not heal through lifesteal when the hero receives no damage', function () {
    $enemy = EncounterEnemy::factory()->create([
        'attack' => 10,
        'current_health' => 30,
        'max_health' => 100,
    ]);

    $hero = Hero::factory()->create([
        'current_health' => 100,
        'max_health' => 100,
        'defense' => 100,
    ]);

    $damage = app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility([
            'key' => 'vampiric_strike',
            'effect' => 'lifesteal',
            'parameters' => [
                'percentage' => 100,
            ],
        ]),
    );

    expect($damage)->toBe(0)
        ->and($hero->fresh()->current_health)->toBe(100)
        ->and($enemy->fresh()->current_health)->toBe(30);
});

it('applies an active attack buff without modifying the base attack', function () {
    $enemy = EncounterEnemy::factory()->create([
        'enemy_key' => 'bandit_raider',
        'attack' => 20,
    ]);

    $hero = Hero::factory()->create();

    $damage = app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility([
            'key' => 'battle_fury',
            'name' => 'Battle Fury',
            'effect' => 'buff',
            'parameters' => [
                'stat' => 'attack',
                'amount' => 4,
            ],
            'trigger' => [
                'type' => 'health_below',
                'value' => 50,
            ],
            'cooldown' => 4,
        ]),
    );

    expect($damage)->toBe(0)
        ->and($enemy->fresh()->attack)->toBe(20)
        ->and($enemy->fresh()->ability_state['active_effects'])->toBe([
            [
                'key' => 'battle_fury',
                'type' => 'stat_modifier',
                'stat' => 'attack',
                'amount' => 4,
                'duration' => null,
                'source' => 'bandit_raider',
                'trigger' => [
                    'type' => 'health_below',
                    'value' => 50,
                ],
            ],
        ])
        ->and(app(CalculateEffectiveStat::class)->execute(
            $enemy->fresh(),
            'attack',
        ))->toBe(24);
});

it('applies an active defense buff without modifying the base defense', function () {
    $enemy = EncounterEnemy::factory()->create([
        'enemy_key' => 'cinderfiend',
        'defense' => 10,
    ]);

    $hero = Hero::factory()->create();

    app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility([
            'key' => 'iron_hide',
            'effect' => 'buff',
            'parameters' => [
                'stat' => 'defense',
                'amount' => 5,
            ],
        ]),
    );

    expect($enemy->fresh()->defense)->toBe(10)
        ->and(app(CalculateEffectiveStat::class)->execute(
            $enemy->fresh(),
            'defense',
        ))->toBe(15);
});

it('sets the cooldown after applying an active buff', function () {
    $enemy = EncounterEnemy::factory()->create();

    $hero = Hero::factory()->create();

    app(ExecuteEnemyAbility::class)->execute(
        $enemy,
        $hero,
        damagingAbility([
            'key' => 'battle_fury',
            'effect' => 'buff',
            'parameters' => [
                'stat' => 'attack',
                'amount' => 4,
            ],
            'cooldown' => 4,
        ]),
    );

    expect($enemy->fresh()->ability_state['cooldowns']['battle_fury'])
        ->toBe(4);
});
