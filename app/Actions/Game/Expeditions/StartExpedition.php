<?php

namespace App\Actions\Game\Expeditions;

use App\Models\Hero;

class StartExpedition
{
    public function execute(Hero $hero): void
    {
        $hero->current_health = $hero->max_health;
        $hero->save();
    }
}
