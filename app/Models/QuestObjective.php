<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'type',
    'target_type',
    'target_key',
    'required_quantity',
    'current_quantity',
    'sort_order',
])]
class QuestObjective extends Model
{
    use HasFactory;

    public function quest(): BelongsTo
    {
        return $this->belongsTo(Quest::class);
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(Target::class);
    }
}
