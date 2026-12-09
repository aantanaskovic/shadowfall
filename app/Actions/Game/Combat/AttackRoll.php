<?php

namespace App\Actions\Game\Combat;

class AttackRoll
{
    public function execute(): int
    {
        return random_int(1, 100);
    }
}
