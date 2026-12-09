<?php

namespace App\Actions\Game\Hero;

use App\Models\Game;
use App\Models\Hero;
use Illuminate\Support\Facades\DB;
use LogicException;

class CreateHero
{
    public function handle(Game $game, string $name): Hero
    {
        return DB::transaction(function () use ($game, $name) {
            if ($game->hero()->exists()) {
                throw new LogicException('The game already has a hero.');
            }

            $difficulty = $game->settings['difficulty'] ?? 'normal';

            [$attack, $defense] = match ($difficulty) {
                'easy' => [12, 6],
                'hard' => [8, 4],
                default => [10, 5],
            };

            return $game->hero()->create([
                'name' => $name,
                'attack' => $attack,
                'defense' => $defense,
                'equipped_weapon' => 'iron-sword',
                'equipped_armor' => 'leather-armor',
            ])->refresh();
        });
    }
}
