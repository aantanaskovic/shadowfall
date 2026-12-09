<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'slug',
    'description',
    'type',
    'x',
    'y',
    'difficulty',
    'status',
    'sort_order',
    'experience_reward',
    'gold_reward',
])]
class Target extends Model
{
    use HasFactory;

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function requirements(): HasMany
    {
        return $this->hasMany(TargetRequirement::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(WorldRegion::class);
    }

    public function stages(): HasMany
    {
        return $this->hasMany(TargetStage::class)
            ->orderBy('sort_order');
    }
}
