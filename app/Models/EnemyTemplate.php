<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'slug',
    'name',
    'region_slug',
    'max_health',
    'attack',
    'defense',
    'experience_reward',
    'gold_reward',
    'edr',
    'edr_override',
    'boss_type',
    'behavior',
    'abilities',
    'is_active',
])]
class EnemyTemplate extends Model
{
    protected function casts(): array
    {
        return [
            'edr' => 'integer',
            'edr_override' => 'integer',
            'abilities' => 'array',
            'is_active' => 'boolean',
        ];
    }

    protected function effectiveEdr(): Attribute
    {
        return Attribute::get(
            fn() => $this->edr_override ?? $this->edr,
        );
    }
}
