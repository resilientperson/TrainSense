<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coaching_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('rec_date');
            $table->unsignedInteger('acute_load_7d')->default(0);
            $table->decimal('chronic_load_28d', 8, 2)->default(0);
            $table->decimal('acwr', 5, 2)->default(0);
            $table->decimal('fatigue_index', 4, 1)->default(0);
            $table->decimal('readiness_score', 5, 1)->default(0);
            $table->enum('zone', ['ISTIRAHAT', 'EASY', 'NORMAL', 'INTENSIF'])->default('NORMAL');
            $table->text('prescription_text');
            $table->json('fuzzy_trace_json')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'rec_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coaching_recommendations');
    }
};
