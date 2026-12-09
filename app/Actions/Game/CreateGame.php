<?php

namespace App\Actions\Game;

use App\Models\Game;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use LogicException;

class CreateGame
{
    public function __construct(
        private readonly GenerateGameWorld $generateGameWorld,
    ) {}

    public function handle(User $user, string $difficulty = 'normal'): Game
    {
        return DB::transaction(function () use ($user, $difficulty) {
            if ($user->game()->exists()) {
                throw new LogicException('The user already has a game.');
            }

            $game = $user->game()->create([
                'settings' => [
                    'difficulty' => $difficulty,
                    'restore_health_after_battle' => true,
                ],
            ]);

            $this->generateGameWorld->handle($game);

            return $game;
        });
    }
}
