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
    'difficulty',
    'status',
    'experience_reward',
    'gold_reward',
    'sort_order',
])]
class Quest extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'claimed_at' => 'datetime',
        ];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function objectives(): HasMany
    {
        return $this->hasMany(QuestObjective::class)
            ->orderBy('sort_order');
    }
}
