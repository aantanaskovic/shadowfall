<?php

use App\Actions\Game\Expeditions\CompleteExpedition;
use App\Models\Hero;

it('awards XP and gold when the expedition succeeds', function () {
    $hero = Hero::factory()->create([
        'experience' => 0,
        'gold' => 0,
    ]);

    app(CompleteExpedition::class)->execute($hero, true, 25, 10);

    expect($hero->fresh()->experience)->toBe(25)
        ->and($hero->fresh()->gold)->toBe(10);
});

it('does not award XP or gold when the expedition fails', function () {
    $hero = Hero::factory()->create([
        'experience' => 20,
        'gold' => 15,
    ]);

    app(CompleteExpedition::class)->execute($hero, false, 25, 10);

    expect($hero->fresh()->experience)->toBe(20)
        ->and($hero->fresh()->gold)->toBe(15);
});

it('leaves the hero with one health after a failed expedition', function () {
    $hero = Hero::factory()->create([
        'current_health' => 35,
        'max_health' => 100,
    ]);

    app(CompleteExpedition::class)->execute($hero, false, 25, 10);

    expect($hero->fresh()->current_health)->toBe(1);
});


it('returns level-up records when an expedition victory advances the hero', function () {
    $hero = Hero::factory()->create([
        'level' => 1,
        'experience' => 0,
        'gold' => 0,
    ]);

    $levelUps = app(CompleteExpedition::class)->execute(
        $hero,
        true,
        150,
        10,
    );

    expect($levelUps)->toBe([
        [
            'level' => 2,
            'remaining_experience' => 50,
            'experience_to_next_level' => 200,
        ],
    ])
        ->and($hero->fresh()->level)->toBe(2)
        ->and($hero->fresh()->experience)->toBe(50)
        ->and($hero->fresh()->gold)->toBe(10);
});

it('returns no level-up records when an expedition is lost', function () {
    $hero = Hero::factory()->create([
        'level' => 1,
        'experience' => 0,
        'gold' => 0,
        'current_health' => 30,
    ]);

    $levelUps = app(CompleteExpedition::class)->execute(
        $hero,
        false,
        150,
        10,
    );

    expect($levelUps)->toBe([])
        ->and($hero->fresh()->current_health)->toBe(1)
        ->and($hero->fresh()->experience)->toBe(0)
        ->and($hero->fresh()->gold)->toBe(0);
});
