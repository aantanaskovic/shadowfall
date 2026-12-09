<?php

use App\Models\Game;
use App\Models\Target;
use App\Models\TargetRequirement;
use App\Models\TargetStage;

it('belongs to a game', function () {
    $game = Game::factory()->create();
    $target = Target::factory()->for($game)->create();

    expect($target->game->is($game))->toBeTrue();
});

it('allows a game to have multiple targets', function () {
    $game = Game::factory()->create();

    Target::factory()->count(3)->for($game)->create();

    expect($game->targets)->toHaveCount(3);
});

it('uses the expected default status', function () {
    $target = Target::factory()->create();

    expect($target->status)->toBe('locked');
});

it('allows the same slug in different games', function () {
    $firstGame = Game::factory()->create();
    $secondGame = Game::factory()->create();

    Target::factory()->for($firstGame)->create(['slug' => 'ancient-forest']);
    Target::factory()->for($secondGame)->create(['slug' => 'ancient-forest']);

    expect(Target::query()->where('slug', 'ancient-forest')->count())->toBe(2);
});

it('does not allow duplicate slugs within the same game', function () {
    $game = Game::factory()->create();

    Target::factory()->for($game)->create(['slug' => 'ancient-forest']);

    expect(fn() => Target::factory()->for($game)->create([
        'slug' => 'ancient-forest',
    ]))->toThrow(\Illuminate\Database\QueryException::class);
});

it('has many requirements', function () {
    $target = Target::factory()->create();

    TargetRequirement::factory()->count(2)->for($target)->create();

    expect($target->requirements)->toHaveCount(2);
});

it('has many stages', function () {
    $target = Target::factory()->create();

    TargetStage::factory()->for($target)->create(['sort_order' => 1]);
    TargetStage::factory()->for($target)->create(['sort_order' => 2]);
    TargetStage::factory()->for($target)->create(['sort_order' => 3]);

    expect($target->stages)->toHaveCount(3);
});

it('deletes its requirements and stages when deleted', function () {
    $target = Target::factory()->create();

    TargetRequirement::factory()->for($target)->create();
    TargetStage::factory()->for($target)->create();

    $target->delete();

    expect(TargetRequirement::query()->count())->toBe(0)
        ->and(TargetStage::query()->count())->toBe(0);
});
