<?php

use App\Models\Target;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('target_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Target::class)->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->foreignIdFor(Target::class, 'required_target_id')
                ->nullable()
                ->constrained()
                ->restrictOnDelete();
            $table->string('required_item_key')->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->timestamps();

            $table->index(['target_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('target_requirements');
    }
};
