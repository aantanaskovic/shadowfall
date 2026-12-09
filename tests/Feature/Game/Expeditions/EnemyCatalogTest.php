<?php

use App\Actions\Game\Expeditions\EnemyCatalog;

it('returns all available enemies', function () {
    $enemies = app(EnemyCatalog::class)->all();

    expect($enemies)->toHaveCount(3);
});

it('returns the expected enemy attributes and rewards', function (
    array $expectedEnemy,
) {
    $enemies = app(EnemyCatalog::class)->all();

    expect($enemies)->toContain($expectedEnemy);
})->with([
    'Cave Goblin' => [[
        'name' => 'Cave Goblin',
        'current_health' => 30,
        'max_health' => 30,
        'attack' => 6,
        'defense' => 2,
        'experience_reward' => 25,
        'gold_reward' => 10,
    ]],
    'Dungeon Skeleton' => [[
        'name' => 'Dungeon Skeleton',
        'current_health' => 40,
        'max_health' => 40,
        'attack' => 8,
        'defense' => 1,
        'experience_reward' => 35,
        'gold_reward' => 15,
    ]],
    'Cave Brute' => [[
        'name' => 'Cave Brute',
        'current_health' => 60,
        'max_health' => 60,
        'attack' => 9,
        'defense' => 4,
        'experience_reward' => 50,
        'gold_reward' => 25,
    ]],
]);

it('initializes every enemy with full health', function () {
    $enemies = app(EnemyCatalog::class)->all();

    foreach ($enemies as $enemy) {
        expect($enemy['current_health'])
            ->toBe($enemy['max_health']);
    }
});

it('returns enemies with unique names', function () {
    $enemies = app(EnemyCatalog::class)->all();

    $names = array_column($enemies, 'name');

    expect(array_unique($names))->toHaveCount(count($enemies));
});

it('returns a random enemy from the catalog', function () {
    $catalog = app(EnemyCatalog::class);

    expect($catalog->all())->toContain($catalog->random());
});

it('returns a random enemy with the complete data structure', function () {
    $enemy = app(EnemyCatalog::class)->random();

    expect($enemy)->toHaveKeys([
        'name',
        'current_health',
        'max_health',
        'attack',
        'defense',
        'experience_reward',
        'gold_reward',
    ]);
});
