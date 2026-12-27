<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workout_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('workout_date');
            $table->string('sport_type', 30);
            $table->unsignedSmallInteger('duration_min');
            $table->unsignedTinyInteger('rpe');
            $table->unsignedTinyInteger('sleep_quality');
            $table->unsignedInteger('session_load');
            $table->string('notes', 200)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'workout_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workout_logs');
    }
};
