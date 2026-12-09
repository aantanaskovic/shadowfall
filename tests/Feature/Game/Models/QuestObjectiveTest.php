<?php

use App\Models\Quest;
use App\Models\QuestObjective;
use App\Models\Target;

it('belongs to a quest', function () {
    $quest = Quest::factory()->create();

    $objective = QuestObjective::factory()
        ->for($quest)
        ->create();

    expect($objective->quest)
        ->toBeInstanceOf(Quest::class)
        ->and($objective->quest->is($quest))->toBeTrue();
});

it('can belong to a target', function () {
    $target = Target::factory()->create();

    $objective = QuestObjective::factory()
        ->for($target, 'target')
        ->create();

    expect($objective->target)
        ->toBeInstanceOf(Target::class)
        ->and($objective->target->is($target))->toBeTrue();
});

it('can exist without a target', function () {
    $objective = QuestObjective::factory()->create();

    expect($objective->target_id)->toBeNull()
        ->and($objective->target)->toBeNull();
});

it('uses the expected default progress values', function () {
    $objective = QuestObjective::factory()->create();

    expect($objective->required_quantity)->toBe(1)
        ->and($objective->current_quantity)->toBe(0)
        ->and($objective->sort_order)->toBe(0);
});

it('stores objective progress', function () {
    $objective = QuestObjective::factory()->create();

    $objective->update([
        'current_quantity' => 2,
    ]);

    expect($objective->fresh()->current_quantity)->toBe(2);
});

it('is deleted when its quest is deleted', function () {
    $quest = Quest::factory()->create();

    $objective = QuestObjective::factory()
        ->for($quest)
        ->create();

    $quest->delete();

    $this->assertDatabaseMissing('quest_objectives', [
        'id' => $objective->id,
    ]);
});
