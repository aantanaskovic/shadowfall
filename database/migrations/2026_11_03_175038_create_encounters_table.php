<?php

use App\Models\TargetStage;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('encounters', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(TargetStage::class)->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('status')->default('locked');
            $table->timestamps();

            $table->unique(['target_stage_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('encounters');
    }
};
