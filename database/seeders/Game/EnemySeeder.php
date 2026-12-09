<?php

namespace Database\Seeders\Game;

use Database\Seeders\Game\Enemies\AshenDominionSeeder;
use Database\Seeders\Game\Enemies\CursedHighlandsSeeder;
use Database\Seeders\Game\Enemies\DrownedMarchesSeeder;
use Database\Seeders\Game\Enemies\ForsakenCoastSeeder;
use Database\Seeders\Game\Enemies\HollowwoodSeeder;
use Illuminate\Database\Seeder;

class EnemySeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ForsakenCoastSeeder::class,
            DrownedMarchesSeeder::class,
            HollowwoodSeeder::class,
            CursedHighlandsSeeder::class,
            AshenDominionSeeder::class,
        ]);
    }
}
