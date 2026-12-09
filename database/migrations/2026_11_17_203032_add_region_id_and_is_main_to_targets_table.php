<?php

use App\Models\WorldRegion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('targets', function (Blueprint $table) {
            $table->foreignIdFor(WorldRegion::class, 'region_id')
                ->nullable()
                ->after('game_id')
                ->constrained('world_regions')
                ->nullOnDelete();

            $table->boolean('is_main')
                ->default(false)
                ->after('region_id');
        });
    }

    public function down(): void
    {
        Schema::table('targets', function (Blueprint $table) {
            $table->dropForeign(['region_id']);
            $table->dropColumn(['region_id', 'is_main']);
        });
    }
};
