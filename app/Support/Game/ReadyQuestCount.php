<?php

namespace App\Support\Game;

use App\Models\Game;
use Illuminate\Support\Facades\Cache;

class ReadyQuestCount
{
    private function cacheKey(Game $game): string
    {
        return 'game:' . $game->id . ':ready-quest-count';
    }

    public function get(Game $game): int
    {
        return Cache::remember(
            $this->cacheKey($game),
            now()->addHours(24),
            fn() => $game->quests()
                ->where('status', 'ready')
                ->count()
        );
    }

    public function refresh(Game $game): int
    {
        $count = $game->quests()
            ->where('status', 'ready')
            ->count();

        Cache::put(
            $this->cacheKey($game),
            $count,
            now()->addHours(24)
        );

        return $count;
    }

    public function forget(Game $game): void
    {
        Cache::forget($this->cacheKey($game));
    }
}
