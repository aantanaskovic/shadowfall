<?php

use App\Models\Game;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('heroes', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Game::class)->unique()->constrained()->cascadeOnDelete();
            $table->string('name')->default('adventurer');
            $table->unsignedInteger('level')->default(1);
            $table->unsignedInteger('current_health')->default(100);
            $table->unsignedInteger('max_health')->default(100);
            $table->unsignedInteger('attack')->default(10);
            $table->unsignedInteger('defense')->default(5);
            $table->unsignedInteger('experience')->default(0);
            $table->unsignedInteger('gold')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('heroes');
    }
};
