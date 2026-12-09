<?php

use App\Actions\Game\Progression\AwardExperience;
use App\Models\Hero;

it('levels up when the hero reaches the current XP threshold', function () {
    $hero = Hero::factory()->create();

    app(AwardExperience::class)->execute($hero, 100);

    expect($hero->fresh()->level)->toBe(2)
        ->and($hero->fresh()->experience)->toBe(0);
});

it('carries excess XP into the next level', function () {
    $hero = Hero::factory()->create();

    app(AwardExperience::class)->execute($hero, 125);

    expect($hero->fresh()->level)->toBe(2)
        ->and($hero->fresh()->experience)->toBe(25);
});

it('levels up multiple times when enough XP is awarded', function () {
    $hero = Hero::factory()->create();

    app(AwardExperience::class)->execute($hero, 300);

    expect($hero->fresh()->level)->toBe(3)
        ->and($hero->fresh()->experience)->toBe(0);
});

it('increases stats and fully restores health on level up', function () {
    $hero = Hero::factory()->create([
        'current_health' => 40,
        'max_health' => 100,
        'attack' => 10,
        'defense' => 5,
    ]);

    app(AwardExperience::class)->execute($hero, 100);

    $hero->refresh();

    expect($hero->level)->toBe(2)
        ->and($hero->max_health)->toBe(120)
        ->and($hero->current_health)->toBe(120)
        ->and($hero->attack)->toBe(12)
        ->and($hero->defense)->toBe(6);
});

it('restores health to the new maximum after multiple level-ups', function () {
    $hero = Hero::factory()->create([
        'current_health' => 40,
        'max_health' => 100,
    ]);

    app(AwardExperience::class)->execute($hero, 300);

    $hero->refresh();

    expect($hero->level)->toBe(3)
        ->and($hero->max_health)->toBe(140)
        ->and($hero->current_health)->toBe(140)
        ->and($hero->attack)->toBe(14)
        ->and($hero->defense)->toBe(7);
});


it('returns no level-up records when experience does not reach the next level', function () {
    $hero = Hero::factory()->create([
        'level' => 1,
        'experience' => 0,
    ]);

    $levelUps = app(AwardExperience::class)->execute($hero, 99);

    expect($levelUps)->toBe([])
        ->and($hero->fresh()->level)->toBe(1)
        ->and($hero->fresh()->experience)->toBe(99);
});

it('returns the level-up record and carries excess experience forward', function () {
    $hero = Hero::factory()->create([
        'level' => 1,
        'experience' => 0,
    ]);

    $levelUps = app(AwardExperience::class)->execute($hero, 150);

    expect($levelUps)->toBe([
        [
            'level' => 2,
            'remaining_experience' => 50,
            'experience_to_next_level' => 200,
        ],
    ])
        ->and($hero->fresh()->level)->toBe(2)
        ->and($hero->fresh()->experience)->toBe(50);
});

it('returns each level-up record in order when gaining multiple levels', function () {
    $hero = Hero::factory()->create([
        'level' => 1,
        'experience' => 0,
    ]);

    $levelUps = app(AwardExperience::class)->execute($hero, 350);

    expect($levelUps)->toBe([
        [
            'level' => 2,
            'remaining_experience' => 250,
            'experience_to_next_level' => 200,
        ],
        [
            'level' => 3,
            'remaining_experience' => 50,
            'experience_to_next_level' => 300,
        ],
    ])
        ->and($hero->fresh()->level)->toBe(3)
        ->and($hero->fresh()->experience)->toBe(50);
});
