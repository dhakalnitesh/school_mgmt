<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_schedule_subjects', function (Blueprint $table) {
            $table->decimal('credit_hours', 5, 2)->nullable()->after('pass_marks_pr');
        });
    }

    public function down(): void
    {
        Schema::table('exam_schedule_subjects', function (Blueprint $table) {
            $table->dropColumn('credit_hours');
        });
    }
};
