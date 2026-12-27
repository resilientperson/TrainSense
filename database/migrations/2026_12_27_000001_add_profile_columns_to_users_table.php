<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('level', ['Pemula', 'Menengah', 'Lanjut'])->default('Menengah')->after('password');
            $table->date('dob')->nullable()->after('level');
            $table->enum('sex', ['L', 'P'])->default('L')->after('dob');
            $table->decimal('weight_kg', 5, 1)->nullable()->after('sex');
            $table->unsignedSmallInteger('height_cm')->nullable()->after('weight_kg');
            $table->unsignedTinyInteger('rhr')->nullable()->after('height_cm');
            $table->json('sports_json')->nullable()->after('rhr');
            $table->unsignedTinyInteger('weekly_target')->default(4)->after('sports_json');
            $table->string('goal', 100)->nullable()->after('weekly_target');
            $table->json('preferences_json')->nullable()->after('goal');
            $table->boolean('onboarding_completed')->default(false)->after('preferences_json');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'level',
                'dob',
                'sex',
                'weight_kg',
                'height_cm',
                'rhr',
                'sports_json',
                'weekly_target',
                'goal',
                'preferences_json',
                'onboarding_completed',
            ]);
        });
    }
};
