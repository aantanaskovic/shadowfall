<?php

use App\Models\Quest;
use App\Models\Target;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quest_objectives', function (Blueprint $table) {
            $table->id();

            $table->foreignIdFor(Quest::class)
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignIdFor(Target::class)
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('type');
            $table->string('target_type')->nullable();
            $table->string('target_key')->nullable();

            $table->unsignedInteger('required_quantity')->default(1);
            $table->unsignedInteger('current_quantity')->default(0);

            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['quest_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quest_objectives');
    }
};
