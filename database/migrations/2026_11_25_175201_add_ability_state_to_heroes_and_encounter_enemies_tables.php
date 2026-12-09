<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('heroes', function (Blueprint $table) {
            $table->json('ability_state')->nullable();
        });

        Schema::table('encounter_enemies', function (Blueprint $table) {
            $table->json('ability_state')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('encounter_enemies', function (Blueprint $table) {
            $table->dropColumn('ability_state');
        });

        Schema::table('heroes', function (Blueprint $table) {
            $table->dropColumn('ability_state');
        });
    }
};
