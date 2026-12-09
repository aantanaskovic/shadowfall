<?php

namespace App\Actions\Game\Progression;

use App\Models\Hero;

class AwardExperience
{

    public function execute(Hero $hero, int $experience): array
    {
        $hero->experience += $experience;
        $levelUps = [];

        while ($hero->experience >= $hero->level * 100) {
            $hero->experience -= $hero->level * 100;
            $hero->level++;
            $hero->max_health += 20;
            $hero->attack += 2;
            $hero->defense += 1;
            $hero->current_health = $hero->max_health;

            $levelUps[] = [
                'level' => $hero->level,
                'remaining_experience' => $hero->experience,
                'experience_to_next_level' => $hero->level * 100,
            ];
        }

        $hero->save();

        return $levelUps;
    }
}
