<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'description',
    'x',
    'y',
    'sort_order',
    'status',
])]
class Encounter extends Model
{
    use HasFactory;

    public function targetStage(): BelongsTo
    {
        return $this->belongsTo(TargetStage::class);
    }

    public function enemies(): HasMany
    {
        return $this->hasMany(EncounterEnemy::class)->orderBy('sort_order');
    }
}
