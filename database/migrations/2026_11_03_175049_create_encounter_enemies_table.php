<?php

use App\Models\Encounter;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('encounter_enemies', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Encounter::class)->constrained()->cascadeOnDelete();
            $table->string('enemy_key');
            $table->string('name');
            $table->unsignedInteger('level')->default(1);
            $table->unsignedInteger('max_health');
            $table->unsignedInteger('current_health');
            $table->unsignedInteger('attack');
            $table->unsignedInteger('defense');
            $table->unsignedInteger('experience_reward')->default(0);
            $table->unsignedInteger('gold_reward')->default(0);
            $table->string('status')->default('alive');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['encounter_id', 'status']);
            $table->unique(['encounter_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('encounter_enemies');
    }
};
