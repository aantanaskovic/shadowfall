<?php

use App\Actions\Game\Combat\CalculateEffectiveStat;
use App\Models\Game;
use App\Models\Hero;

it('returns the base stat when no active effects exist', function () {
    $hero = Hero::factory()->create([
        'attack' => 20,
    ]);

    $result = app(CalculateEffectiveStat::class)->execute($hero, 'attack');

    expect($result)->toBe(20);
});

it('reduces attack by an active attack debuff', function () {
    $hero = Hero::factory()->create([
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

    $result = app(CalculateEffectiveStat::class)->execute($hero, 'attack');

    expect($result)->toBe(15);
});

it('reduces defense by an active defense debuff', function () {
    $hero = Hero::factory()->create([
        'defense' => 10,
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'armor_break',
                    'type' => 'debuff',
                    'stat' => 'defense',
                    'amount' => 4,
                    'duration' => 2,
                    'source' => 'mire_witch',
                ],
            ],
        ],
    ]);

    $result = app(CalculateEffectiveStat::class)->execute($hero, 'defense');

    expect($result)->toBe(6);
});

it('stacks different debuffs affecting the same stat', function () {
    $hero = Hero::factory()->create([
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
                    'duration' => 3,
                    'source' => 'cursed_warlock',
                ],
            ],
        ],
    ]);

    $result = app(CalculateEffectiveStat::class)->execute($hero, 'attack');

    expect($result)->toBe(12);
});

it('does not reduce a stat below zero', function () {
    $hero = Hero::factory()->create([
        'defense' => 3,
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'armor_break',
                    'type' => 'debuff',
                    'stat' => 'defense',
                    'amount' => 10,
                    'duration' => 2,
                    'source' => 'mire_witch',
                ],
            ],
        ],
    ]);

    $result = app(CalculateEffectiveStat::class)->execute($hero, 'defense');

    expect($result)->toBe(0);
});

it('ignores effects that do not affect the requested stat', function () {
    $hero = Hero::factory()->create([
        'attack' => 20,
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

    $result = app(CalculateEffectiveStat::class)->execute($hero, 'attack');

    expect($result)->toBe(20);
});

it('preserves the base stat when calculating an effective stat', function () {
    $hero = Hero::factory()->create([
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

    app(CalculateEffectiveStat::class)->execute($hero, 'attack');

    expect($hero->fresh()->attack)->toBe(20);
});

it('increases attack by an active passive stat modifier', function () {
    $hero = Hero::factory()->create([
        'attack' => 20,
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'battle_fury',
                    'type' => 'stat_modifier',
                    'stat' => 'attack',
                    'amount' => 5,
                    'duration' => null,
                    'source' => 'berserker',
                    'trigger' => ['type' => 'always'],
                ],
            ],
        ],
    ]);

    $result = app(CalculateEffectiveStat::class)->execute($hero, 'attack');

    expect($result)->toBe(25)
        ->and($hero->fresh()->attack)->toBe(20);
});

it('increases defense by an active passive stat modifier', function () {
    $hero = Hero::factory()->create([
        'defense' => 10,
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'thick_hide',
                    'type' => 'stat_modifier',
                    'stat' => 'defense',
                    'amount' => 5,
                    'duration' => null,
                    'source' => 'glacier_troll',
                    'trigger' => ['type' => 'always'],
                ],
            ],
        ],
    ]);

    $result = app(CalculateEffectiveStat::class)->execute($hero, 'defense');

    expect($result)->toBe(15);
});

it('combines passive stat modifiers with active debuffs', function () {
    $hero = Hero::factory()->create([
        'defense' => 20,
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'thick_hide',
                    'type' => 'stat_modifier',
                    'stat' => 'defense',
                    'amount' => 5,
                    'duration' => null,
                    'source' => 'glacier_troll',
                    'trigger' => ['type' => 'always'],
                ],
                [
                    'key' => 'armor_break',
                    'type' => 'debuff',
                    'stat' => 'defense',
                    'amount' => 8,
                    'duration' => 2,
                    'source' => 'mire_witch',
                ],
            ],
        ],
    ]);

    $result = app(CalculateEffectiveStat::class)->execute($hero, 'defense');

    expect($result)->toBe(17);
});

it('does not apply an expired passive stat modifier', function () {
    $hero = Hero::factory()->create([
        'attack' => 20,
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'battle_fury',
                    'type' => 'stat_modifier',
                    'stat' => 'attack',
                    'amount' => 5,
                    'duration' => 0,
                    'source' => 'berserker',
                    'trigger' => ['type' => 'always'],
                ],
            ],
        ],
    ]);

    $result = app(CalculateEffectiveStat::class)->execute($hero, 'attack');

    expect($result)->toBe(20);
});

it('increases attack by 2 when using Iron Sword', function () {
    $hero = Hero::factory()->create([
        'attack' => 20,
        'equipped_weapon' => 'iron-sword',
    ]);

    $result = app(CalculateEffectiveStat::class)->execute($hero, 'attack');

    expect($result)->toBe(22);
});

it('increases defense by 1 when using Leather Armor', function () {
    $hero = Hero::factory()->create([
        'defense' => 10,
        'equipped_armor' => 'leather-armor',
    ]);

    $result = app(CalculateEffectiveStat::class)->execute($hero, 'defense');

    expect($result)->toBe(11);
});

it('increases attack by 4 when using Warden\'s Edge', function () {
    $hero = Hero::factory()->create([
        'attack' => 20,
        'equipped_weapon' => 'wardens-edge',
    ]);

    $result = app(CalculateEffectiveStat::class)->execute($hero, 'attack');

    expect($result)->toBe(24);
});

it('increases attack by 6 when using Dreadfang', function () {
    $hero = Hero::factory()->create([
        'attack' => 20,
        'equipped_weapon' => 'dreadfang',
    ]);

    $result = app(CalculateEffectiveStat::class)->execute($hero, 'attack');

    expect($result)->toBe(26);
});

it('increases attack by 10 when using Soulreaper', function () {
    $hero = Hero::factory()->create([
        'attack' => 20,
        'equipped_weapon' => 'soulreaper',
    ]);

    $result = app(CalculateEffectiveStat::class)->execute($hero, 'attack');

    expect($result)->toBe(30);
});

it('increases defense by 2 when using Ironclad Armor', function () {
    $hero = Hero::factory()->create([
        'defense' => 10,
        'equipped_armor' => 'ironclad-armor',
    ]);

    $result = app(CalculateEffectiveStat::class)->execute($hero, 'defense');

    expect($result)->toBe(12);
});

it('increases defense by 3 when using Dreadguard', function () {
    $hero = Hero::factory()->create([
        'defense' => 10,
        'equipped_armor' => 'dreadguard',
    ]);

    $result = app(CalculateEffectiveStat::class)->execute($hero, 'defense');

    expect($result)->toBe(13);
});

it('increases defense by 5 when using Aegis of Eternity', function () {
    $hero = Hero::factory()->create([
        'defense' => 10,
        'equipped_armor' => 'aegis-of-eternity',
    ]);

    $result = app(CalculateEffectiveStat::class)->execute($hero, 'defense');

    expect($result)->toBe(15);
});

it('combines equipment bonuses with passive modifiers and debuffs', function () {
    $hero = Hero::factory()->create([
        'attack' => 20,
        'equipped_weapon' => 'dreadfang',
        'ability_state' => [
            'cooldowns' => [],
            'active_effects' => [
                [
                    'key' => 'battle_fury',
                    'type' => 'stat_modifier',
                    'stat' => 'attack',
                    'amount' => 5,
                    'duration' => null,
                    'source' => 'berserker',
                    'trigger' => ['type' => 'always'],
                ],
                [
                    'key' => 'weaken',
                    'type' => 'debuff',
                    'stat' => 'attack',
                    'amount' => 3,
                    'duration' => 2,
                    'source' => 'mire_witch',
                ],
            ],
        ],
    ]);

    $result = app(CalculateEffectiveStat::class)->execute($hero, 'attack');

    expect($result)->toBe(28);
});

it('does not apply easy difficulty bonuses when calculating effective stats', function () {
    $game = Game::factory()->create([
        'settings' => ['difficulty' => 'easy'],
    ]);

    $hero = Hero::factory()->create([
        'game_id' => $game->id,
        'attack' => 20,
        'defense' => 10,
        'equipped_weapon' => 'iron-sword',
        'equipped_armor' => 'leather-armor',
    ]);

    $calculator = app(CalculateEffectiveStat::class);

    expect($calculator->execute($hero, 'attack'))->toBe(22)
        ->and($calculator->execute($hero, 'defense'))->toBe(11)
        ->and($hero->fresh()->attack)->toBe(20)
        ->and($hero->fresh()->defense)->toBe(10);
});

it('does not apply normal difficulty bonuses when calculating effective stats', function () {
    $game = Game::factory()->create([
        'settings' => ['difficulty' => 'normal'],
    ]);

    $hero = Hero::factory()->create([
        'game_id' => $game->id,
        'attack' => 20,
        'defense' => 10,
        'equipped_weapon' => 'iron-sword',
        'equipped_armor' => 'leather-armor',
    ]);

    $calculator = app(CalculateEffectiveStat::class);

    expect($calculator->execute($hero, 'attack'))->toBe(22)
        ->and($calculator->execute($hero, 'defense'))->toBe(11);
});

it('does not apply hard difficulty penalties when calculating effective stats', function () {
    $game = Game::factory()->create([
        'settings' => ['difficulty' => 'hard'],
    ]);

    $hero = Hero::factory()->create([
        'game_id' => $game->id,
        'attack' => 20,
        'defense' => 10,
        'equipped_weapon' => 'iron-sword',
        'equipped_armor' => 'leather-armor',
    ]);

    $calculator = app(CalculateEffectiveStat::class);

    expect($calculator->execute($hero, 'attack'))->toBe(22)
        ->and($calculator->execute($hero, 'defense'))->toBe(11)
        ->and($hero->fresh()->attack)->toBe(20)
        ->and($hero->fresh()->defense)->toBe(10);
});
