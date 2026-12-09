<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'type',
    'required_item_key',
    'quantity',
])]
class TargetRequirement extends Model
{
    use HasFactory;

    public function target(): BelongsTo
    {
        return $this->belongsTo(Target::class);
    }

    public function requiredTarget(): BelongsTo
    {
        return $this->belongsTo(Target::class, 'required_target_id');
    }
}
