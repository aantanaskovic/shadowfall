<?php

use App\Catalogs\Game\EnemyCatalog;

it('provides all available enemies', function () {
    $enemies = EnemyCatalog::all();

    expect($enemies)->toHaveCount(3)
        ->and(array_column($enemies, 'key'))->toBe([
            'cave_goblin',
            'dungeon_skeleton',
            'cave_brute',
        ]);
});

it('defines the expected enemy attributes', function (
    string $key,
    string $name,
    int $health,
    int $attack,
    int $defense,
    int $experience,
    int $gold,
) {
    $enemy = collect(EnemyCatalog::all())
        ->firstWhere('key', $key);

    expect($enemy)->not->toBeNull()
        ->and($enemy['name'])->toBe($name)
        ->and($enemy['max_health'])->toBe($health)
        ->and($enemy['attack'])->toBe($attack)
        ->and($enemy['defense'])->toBe($defense)
        ->and($enemy['experience_reward'])->toBe($experience)
        ->and($enemy['gold_reward'])->toBe($gold);
})->with([
    'Cave Goblin' => [
        'cave_goblin',
        'Cave Goblin',
        30,
        6,
        2,
        25,
        10,
    ],
    'Dungeon Skeleton' => [
        'dungeon_skeleton',
        'Dungeon Skeleton',
        40,
        8,
        1,
        35,
        15,
    ],
    'Cave Brute' => [
        'cave_brute',
        'Cave Brute',
        60,
        9,
        4,
        50,
        25,
    ],
]);

it('does not store current health in the enemy catalog', function () {
    foreach (EnemyCatalog::all() as $enemy) {
        expect($enemy)->not->toHaveKey('current_health');
    }
});

it('returns a random available enemy', function () {
    $enemy = EnemyCatalog::random();

    expect(array_column(EnemyCatalog::all(), 'key'))
        ->toContain($enemy['key']);
});
