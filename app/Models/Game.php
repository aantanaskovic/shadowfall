<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['settings'])]
class Game extends Model
{
    use HasFactory;

    protected $attributes = [
        'settings' => '{"difficulty":"normal","restore_health_after_battle":true}',
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hero(): HasOne
    {
        return $this->hasOne(Hero::class);
    }

    public function regions(): HasMany
    {
        return $this->hasMany(WorldRegion::class);
    }

    public function connections(): HasMany
    {
        return $this->hasMany(WorldConnection::class);
    }

    public function targets(): HasMany
    {
        return $this->hasMany(Target::class);
    }

    public function quests(): HasMany
    {
        return $this->hasMany(Quest::class);
    }
}
