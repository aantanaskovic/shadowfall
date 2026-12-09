<?php

namespace App\Actions\Game\Combat;

class CalculateDamage
{
    public function execute(int $attack, int $defense): int
    {
        return max(0, $attack - $defense);
    }
}
