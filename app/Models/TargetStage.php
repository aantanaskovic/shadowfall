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
    'sort_order',
    'status',
])]
class TargetStage extends Model
{
    use HasFactory;

    public function target(): BelongsTo
    {
        return $this->belongsTo(Target::class);
    }

    public function encounters(): HasMany
    {
        return $this->hasMany(Encounter::class)
            ->orderBy('sort_order');
    }
}
