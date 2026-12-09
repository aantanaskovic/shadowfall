<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorldConnection extends Model
{
    protected function casts(): array
    {
        return [
            'region_positions' => 'array',
        ];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function fromRegion(): BelongsTo
    {
        return $this->belongsTo(WorldRegion::class, 'from_region_id');
    }

    public function toRegion(): BelongsTo
    {
        return $this->belongsTo(WorldRegion::class, 'to_region_id');
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(Target::class);
    }
}
