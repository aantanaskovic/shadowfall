<?php

use App\Models\Game;
use App\Models\Target;
use App\Models\WorldRegion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('world_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Game::class)->constrained()->cascadeOnDelete();
            $table->foreignIdFor(WorldRegion::class, 'from_region_id')->constrained('world_regions')->cascadeOnDelete();
            $table->foreignIdFor(WorldRegion::class, 'to_region_id')->constrained('world_regions')->cascadeOnDelete();
            $table->foreignIdFor(Target::class)->unique()->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['game_id', 'from_region_id', 'to_region_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('world_connections');
    }
};
