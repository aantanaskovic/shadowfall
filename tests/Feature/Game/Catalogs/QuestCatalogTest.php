<?php

use App\Catalogs\Game\QuestCatalog;

it('defines First Blood as the initial quest with a first encounter objective', function () {
    $quest = collect(QuestCatalog::all())
        ->firstWhere('slug', 'first-blood');

    expect($quest)->not->toBeNull()
        ->and($quest['name'])->toBe('First Blood')
        ->and($quest['difficulty'])->toBe('easy')
        ->and($quest['status'])->toBe('active')
        ->and($quest['experience_reward'])->toBe(25)
        ->and($quest['gold_reward'])->toBe(10)
        ->and($quest['sort_order'])->toBe(1)
        ->and($quest['objectives'])->toHaveCount(1)
        ->and($quest['objectives'][0]['type'])->toBe('complete_encounters')
        ->and($quest['objectives'][0]['required_quantity'])->toBe(1);
});
