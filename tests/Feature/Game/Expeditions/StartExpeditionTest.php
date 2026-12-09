<?php

use App\Actions\Game\Expeditions\StartExpedition;
use App\Models\Hero;

it('restores the hero to full health before a new expedition', function () {
    $hero = Hero::factory()->create([
        'current_health' => 35,
        'max_health' => 100,
    ]);

    app(StartExpedition::class)->execute($hero);

    expect($hero->fresh()->current_health)->toBe(100);
});
