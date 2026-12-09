<?php

namespace App\Models;

use App\Models\EnemyTemplate;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'enemy_key',
    'name',
    'level',
    'max_health',
    'current_health',
    'attack',
    'defense',
    'experience_reward',
    'gold_reward',
    'status',
    'sort_order',
    'edr',
    'boss_type',
    'behavior',
    'abilities',
    'ability_state',
])]
class EncounterEnemy extends Model
{
    use HasFactory;

    protected $attributes = [
        'ability_state' => '{"cooldowns":[],"active_effects":[]}',
    ];

    protected static function booted(): void
    {
        static::creating(function (EncounterEnemy $enemy) {
            $enemy->current_health ??= $enemy->max_health;
        });
    }

    protected function casts(): array
    {
        return [
            'edr' => 'integer',
            'abilities' => 'array',
            'ability_state' => 'array',
        ];
    }

    public function enemyTemplate(): BelongsTo
    {
        return $this->belongsTo(EnemyTemplate::class);
    }

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class);
    }
}
