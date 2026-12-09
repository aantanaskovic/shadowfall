<?php

use App\Models\Encounter;
use App\Models\Target;
use App\Models\TargetStage;

it('belongs to a target stage', function () {
    $stage = TargetStage::factory()->create();
    $encounter = Encounter::factory()->for($stage)->create();

    expect($encounter->targetStage->is($stage))->toBeTrue();
});

it('allows a target to have multiple stages', function () {
    $target = Target::factory()->create();

    TargetStage::factory()->for($target)->create(['sort_order' => 1]);
    TargetStage::factory()->for($target)->create(['sort_order' => 2]);
    TargetStage::factory()->for($target)->create(['sort_order' => 3]);

    expect($target->stages)->toHaveCount(3);
});

it('uses the expected default status', function () {
    $stage = TargetStage::factory()->create();

    expect($stage->status)->toBe('locked');
});

it('has many encounters', function () {
    $stage = TargetStage::factory()->create();

    Encounter::factory()->for($stage)->create(['sort_order' => 1]);
    Encounter::factory()->for($stage)->create(['sort_order' => 2]);
    Encounter::factory()->for($stage)->create(['sort_order' => 3]);

    expect($stage->encounters)->toHaveCount(3);
});
