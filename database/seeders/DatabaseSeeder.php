<?php

namespace Database\Seeders;

use App\Models\User;
use Database\Seeders\Game\EnemySeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            EnemySeeder::class,
        ]);

        if (app()->environment('local')) {
            User::query()->firstOrCreate(
                ['email' => 'demo@shadowfall.local'],
                [
                    'name' => 'Shadowfall Adventurer',
                    'password' => Hash::make('shadowfall-demo'),
                ],
            );
        }
    }
}
