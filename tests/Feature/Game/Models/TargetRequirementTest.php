<?php

use App\Models\Target;
use App\Models\TargetRequirement;

it('belongs to a target', function () {
    $target = Target::factory()->create();
    $requirement = TargetRequirement::factory()->for($target)->create();

    expect($requirement->target->is($target))->toBeTrue();
});

it('allows a target to have multiple requirements', function () {
    $target = Target::factory()->create();

    TargetRequirement::factory()->count(2)->for($target)->create();

    expect($target->requirements)->toHaveCount(2);
});

it('stores a target completion requirement', function () {
    $requiredTarget = Target::factory()->create();
    $target = Target::factory()->create();

    $requirement = TargetRequirement::factory()
        ->for($target)
        ->create([
            'type' => 'target_completed',
        ]);

    $requirement->requiredTarget()->associate($requiredTarget);
    $requirement->save();

    expect($requirement->type)->toBe('target_completed')
        ->and($requirement->required_target_id)->toBe($requiredTarget->id);
});

it('stores an item ownership requirement', function () {
    $requirement = TargetRequirement::factory()->create([
        'type' => 'item_owned',
        'required_item_key' => 'ancient-key',
        'quantity' => 1,
    ]);

    expect($requirement->type)->toBe('item_owned')
        ->and($requirement->required_item_key)->toBe('ancient-key')
        ->and($requirement->quantity)->toBe(1);
});
