<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'name',
    'level',
    'current_health',
    'max_health',
    'attack',
    'defense',
    'experience',
    'gold',
    'portrait_path',
    'ability_state',
    'equipped_weapon',
    'equipped_armor',
])]
class Hero extends Model
{
    /** @use HasFactory<\Database\Factories\HeroFactory> */
    use HasFactory;

    protected $attributes = [
        'portrait_path' => 'images/heroes/default.png',
        'ability_state' => '{"cooldowns":[],"active_effects":[]}',
    ];

    protected function casts(): array
    {
        return [
            'ability_state' => 'array',
        ];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }
}
