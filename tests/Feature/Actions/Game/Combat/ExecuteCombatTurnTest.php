<?php

use App\Actions\Game\Combat\ExecuteCombatTurn;

it('returns a victory when the hero defeats the last enemy', function () {
    $context = createWorldMapCombatContext(
        heroAttributes: [
            'current_health' => 100,
            'max_health' => 100,
            'attack' => 1000,
            'defense' => 100,
        ],
        encounterAttributes: [
            'status' => 'in_progress',
        ],
        enemyAttributes: [
            'current_health' => 1,
            'max_health' => 1,
            'attack' => 10,
            'defense' => 0,
        ],
    );

    mockWorldMapCombatActions([1000]);

    $result = app(ExecuteCombatTurn::class)->execute(
        $context['hero'],
        $context['encounter'],
        $context['enemy']->id,
    );

    expect($result['outcome'])->toBe('victory')
        ->and($result['rounds'])->not->toBeEmpty();
});
