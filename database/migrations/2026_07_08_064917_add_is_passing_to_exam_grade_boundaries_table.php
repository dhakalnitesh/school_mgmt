<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('exam_grade_boundaries', function (Blueprint $table) {
            $table->boolean('is_passing')->default(false)->after('grade_point');
        });
    }

    public function down(): void
    {
        Schema::table('exam_grade_boundaries', function (Blueprint $table) {
            $table->dropColumn('is_passing');
        });
    }
};
