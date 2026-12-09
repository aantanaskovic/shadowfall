<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('world_connections', function (Blueprint $table) {
            $table->json('region_positions')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('world_connections', function (Blueprint $table) {
            $table->dropColumn('region_positions');
        });
    }
};
