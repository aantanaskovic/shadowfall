<?php

use App\Models\EnemyTemplate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('encounter_enemies', function (Blueprint $table) {
            $table->foreignIdFor(EnemyTemplate::class)
                ->nullable()
                ->constrained()
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('encounter_enemies', function (Blueprint $table) {
            $table->dropConstrainedForeignId('enemy_template_id');
        });
    }
};
