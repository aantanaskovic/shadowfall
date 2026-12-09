<?php

use App\Models\Game;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quests', function (Blueprint $table) {
            $table->id();

            $table->foreignIdFor(Game::class)
                ->constrained()
                ->cascadeOnDelete();

            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();

            $table->string('difficulty')->default('normal');
            $table->string('status')->default('active');

            $table->unsignedInteger('experience_reward')->default(0);
            $table->unsignedInteger('gold_reward')->default(0);

            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('claimed_at')->nullable();

            $table->timestamps();

            $table->unique(['game_id', 'slug']);
            $table->index(['game_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quests');
    }
};
