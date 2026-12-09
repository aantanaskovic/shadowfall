<?php

namespace App\Catalogs\Game;

class EnemyPortraitCatalog
{
    private const DEFAULT_PORTRAIT = 'images/enemies/default.png';

    private const PORTRAITS = [
        // 'cave_goblin' => 'images/enemies/cave-goblin.png',
        // 'cave_brute' => 'images/enemies/cave-brute.png',
        // 'dungeon_skeleton' => 'images/enemies/dungeon-skeleton.png',

        'coastal-bandit' => 'images/enemies/forsaken-coast/coastal-bandit.png',
        'bandit-archer' => 'images/enemies/forsaken-coast/bandit-archer.png',
        'bandit-raider' => 'images/enemies/forsaken-coast/bandit-raider.png',
        'drowned-sailor' => 'images/enemies/forsaken-coast/drowned-sailor.png',
        'drowned-corsair' => 'images/enemies/forsaken-coast/drowned-corsair.png',
        'shore-stalker' => 'images/enemies/forsaken-coast/shore-stalker.png',
        'saltwater-horror' => 'images/enemies/forsaken-coast/saltwater-horror.png',
        'reef-serpent' => 'images/enemies/forsaken-coast/reef-serpent.png',

        'marsh-drifter' => 'images/enemies/drowned-marches/marsh-drifter.png',
        'bog-rotter' => 'images/enemies/drowned-marches/bog-rotter.png',
        'mire-witch' => 'images/enemies/drowned-marches/mire-witch.png',
        'plague-leech' => 'images/enemies/drowned-marches/plague-leech.png',
        'venomfang-crawler' => 'images/enemies/drowned-marches/venomfang-crawler.png',
        'swamp-stalker' => 'images/enemies/drowned-marches/swamp-stalker.png',
        'mire-abomination' => 'images/enemies/drowned-marches/mire-abomination.png',
        'drowned-warden' => 'images/enemies/drowned-marches/drowned-warden.png',

        'thornback-wolf' => 'images/enemies/hollowwood/thornback-wolf.png',
        'ancient-stag' => 'images/enemies/hollowwood/ancient-stag.png',
        'briar-stalker' => 'images/enemies/hollowwood/briar-stalker.png',
        'rootbound-guardian' => 'images/enemies/hollowwood/rootbound-guardian.png',
        'hollowwood-dryad' => 'images/enemies/hollowwood/hollowwood-dryad.png',
        'cursed-treant' => 'images/enemies/hollowwood/cursed-treant.png',
        'moonfang-panther' => 'images/enemies/hollowwood/moonfang-panther.png',
        'elderwood-sentinel' => 'images/enemies/hollowwood/elderwood-sentinel.png',

        'frostfang-wolf' => 'images/enemies/cursed-highlands/frostfang-wolf.png',
        'iceclaw-bear' => 'images/enemies/cursed-highlands/iceclaw-bear.png',
        'frozen-revenant' => 'images/enemies/cursed-highlands/frozen-revenant.png',
        'cursed-highlander' => 'images/enemies/cursed-highlands/cursed-highlander.png',
        'frostbound-knight' => 'images/enemies/cursed-highlands/frostbound-knight.png',
        'rimewing-harpy' => 'images/enemies/cursed-highlands/rimewing-harpy.png',
        'glacier-troll' => 'images/enemies/cursed-highlands/glacier-troll.png',
        'wyrm-of-the-peaks' => 'images/enemies/cursed-highlands/wyrm-of-the-peaks.png',

        'ashen-imp' => 'images/enemies/ashen-dominion/ashen-imp.png',
        'ember-hound' => 'images/enemies/ashen-dominion/ember-hound.png',
        'cinderfiend' => 'images/enemies/ashen-dominion/cinderfiend.png',
        'magma-brute' => 'images/enemies/ashen-dominion/magma-brute.png',
        'infernal-cultist' => 'images/enemies/ashen-dominion/infernal-cultist.png',
        'ashen-doomguard' => 'images/enemies/ashen-dominion/ashen-doomguard.png',
        'flamewing-drake' => 'images/enemies/ashen-dominion/flamewing-drake.png',
        'elder-inferno-dragon' => 'images/enemies/ashen-dominion/elder-inferno-dragon.png',
    ];

    public static function get(string $enemyKey): string
    {
        return self::PORTRAITS[$enemyKey] ?? self::DEFAULT_PORTRAIT;
    }
}
