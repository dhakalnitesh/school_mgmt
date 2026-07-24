<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('grade_subjects', function (Blueprint $table) {
            $table->dropUnique('grade_subjects_sort_order_unique');
        });

        Schema::table('grade_subjects', function (Blueprint $table) {
            $table->unique(['grade_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::table('grade_subjects', function (Blueprint $table) {
            $table->dropUnique(['grade_id', 'sort_order']);
        });

        Schema::table('grade_subjects', function (Blueprint $table) {
            $table->unique('sort_order');
        });
    }
};
