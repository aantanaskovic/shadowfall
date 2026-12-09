<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enemy_templates', function (Blueprint $table) {
            $table->unsignedTinyInteger('edr')->default(1);
            $table->unsignedTinyInteger('edr_override')->nullable();
            $table->string('boss_type')->default('normal');
            $table->string('behavior')->default('aggressive');
            $table->json('abilities')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('enemy_templates', function (Blueprint $table) {
            $table->dropColumn([
                'edr',
                'edr_override',
                'boss_type',
                'behavior',
                'abilities',
            ]);
        });
    }
};
