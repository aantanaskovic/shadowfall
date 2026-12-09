<?php

use App\Catalogs\Game\EnemyPortraitCatalog;

it('returns a portrait path for every enemy type', function (string $enemyKey, string $expectedPath) {
    expect(EnemyPortraitCatalog::get($enemyKey))
        ->toBe($expectedPath);
})->with([
    // Forsaken Coast
    'coastal bandit' => ['coastal-bandit', 'images/enemies/forsaken-coast/coastal-bandit.png'],
    'bandit archer' => ['bandit-archer', 'images/enemies/forsaken-coast/bandit-archer.png'],
    'bandit raider' => ['bandit-raider', 'images/enemies/forsaken-coast/bandit-raider.png'],
    'drowned sailor' => ['drowned-sailor', 'images/enemies/forsaken-coast/drowned-sailor.png'],
    'drowned corsair' => ['drowned-corsair', 'images/enemies/forsaken-coast/drowned-corsair.png'],
    'shore stalker' => ['shore-stalker', 'images/enemies/forsaken-coast/shore-stalker.png'],
    'saltwater horror' => ['saltwater-horror', 'images/enemies/forsaken-coast/saltwater-horror.png'],
    'reef serpent' => ['reef-serpent', 'images/enemies/forsaken-coast/reef-serpent.png'],

    // Drowned Marches
    'marsh drifter' => ['marsh-drifter', 'images/enemies/drowned-marches/marsh-drifter.png'],
    'bog rotter' => ['bog-rotter', 'images/enemies/drowned-marches/bog-rotter.png'],
    'mire witch' => ['mire-witch', 'images/enemies/drowned-marches/mire-witch.png'],
    'plague leech' => ['plague-leech', 'images/enemies/drowned-marches/plague-leech.png'],
    'venomfang crawler' => ['venomfang-crawler', 'images/enemies/drowned-marches/venomfang-crawler.png'],
    'swamp stalker' => ['swamp-stalker', 'images/enemies/drowned-marches/swamp-stalker.png'],
    'mire abomination' => ['mire-abomination', 'images/enemies/drowned-marches/mire-abomination.png'],
    'drowned warden' => ['drowned-warden', 'images/enemies/drowned-marches/drowned-warden.png'],

    // Hollowwood
    'thornback wolf' => ['thornback-wolf', 'images/enemies/hollowwood/thornback-wolf.png'],
    'ancient stag' => ['ancient-stag', 'images/enemies/hollowwood/ancient-stag.png'],
    'briar stalker' => ['briar-stalker', 'images/enemies/hollowwood/briar-stalker.png'],
    'rootbound guardian' => ['rootbound-guardian', 'images/enemies/hollowwood/rootbound-guardian.png'],
    'hollowwood dryad' => ['hollowwood-dryad', 'images/enemies/hollowwood/hollowwood-dryad.png'],
    'cursed treant' => ['cursed-treant', 'images/enemies/hollowwood/cursed-treant.png'],
    'moonfang panther' => ['moonfang-panther', 'images/enemies/hollowwood/moonfang-panther.png'],
    'elderwood sentinel' => ['elderwood-sentinel', 'images/enemies/hollowwood/elderwood-sentinel.png'],

    // Cursed Highlands
    'frostfang wolf' => ['frostfang-wolf', 'images/enemies/cursed-highlands/frostfang-wolf.png'],
    'iceclaw bear' => ['iceclaw-bear', 'images/enemies/cursed-highlands/iceclaw-bear.png'],
    'frozen revenant' => ['frozen-revenant', 'images/enemies/cursed-highlands/frozen-revenant.png'],
    'cursed highlander' => ['cursed-highlander', 'images/enemies/cursed-highlands/cursed-highlander.png'],
    'frostbound knight' => ['frostbound-knight', 'images/enemies/cursed-highlands/frostbound-knight.png'],
    'rimewing harpy' => ['rimewing-harpy', 'images/enemies/cursed-highlands/rimewing-harpy.png'],
    'glacier troll' => ['glacier-troll', 'images/enemies/cursed-highlands/glacier-troll.png'],
    'wyrm of the peaks' => ['wyrm-of-the-peaks', 'images/enemies/cursed-highlands/wyrm-of-the-peaks.png'],

    // Ashen Dominion
    'ashen imp' => ['ashen-imp', 'images/enemies/ashen-dominion/ashen-imp.png'],
    'ember hound' => ['ember-hound', 'images/enemies/ashen-dominion/ember-hound.png'],
    'cinderfiend' => ['cinderfiend', 'images/enemies/ashen-dominion/cinderfiend.png'],
    'magma brute' => ['magma-brute', 'images/enemies/ashen-dominion/magma-brute.png'],
    'infernal cultist' => ['infernal-cultist', 'images/enemies/ashen-dominion/infernal-cultist.png'],
    'ashen doomguard' => ['ashen-doomguard', 'images/enemies/ashen-dominion/ashen-doomguard.png'],
    'flamewing drake' => ['flamewing-drake', 'images/enemies/ashen-dominion/flamewing-drake.png'],
    'elder inferno dragon' => ['elder-inferno-dragon', 'images/enemies/ashen-dominion/elder-inferno-dragon.png'],
]);

it('returns a default portrait path for an unknown enemy type', function () {
    expect(EnemyPortraitCatalog::get('unknown_enemy'))
        ->toBe('images/enemies/default.png');
});
