<?php

use App\Models\Encounter;
use App\Models\EncounterEnemy;
use App\Models\TargetStage;

it('belongs to a target stage', function () {
    $stage = TargetStage::factory()->create();
    $encounter = Encounter::factory()->for($stage)->create();

    expect($encounter->targetStage->is($stage))->toBeTrue();
});

it('allows a stage to have multiple encounters', function () {
    $stage = TargetStage::factory()->create();

    Encounter::factory()->for($stage)->create(['sort_order' => 1]);
    Encounter::factory()->for($stage)->create(['sort_order' => 2]);

    expect($stage->encounters)->toHaveCount(2);
});

it('uses the expected default status', function () {
    $encounter = Encounter::factory()->create();

    expect($encounter->status)->toBe('locked');
});

it('has many enemies', function () {
    $encounter = Encounter::factory()->create();

    EncounterEnemy::factory()->for($encounter)->create(['sort_order' => 1]);
    EncounterEnemy::factory()->for($encounter)->create(['sort_order' => 2]);
    EncounterEnemy::factory()->for($encounter)->create(['sort_order' => 3]);

    expect($encounter->enemies)->toHaveCount(3);
});
