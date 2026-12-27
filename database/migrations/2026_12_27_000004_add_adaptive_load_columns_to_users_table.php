<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('weekly_load_target')->nullable()->after('weekly_target');
            $table->unsignedInteger('fuzzy_max_load')->nullable()->after('weekly_load_target');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['weekly_load_target', 'fuzzy_max_load']);
        });
    }
};
