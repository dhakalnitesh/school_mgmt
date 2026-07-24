<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_due_items', function (Blueprint $table) {
            $table->foreignId('student_service_enrollment_id')
                ->nullable()
                ->after('fee_assignment_id')
                ->constrained('student_service_enrollments')
                ->nullOnDelete();
        });

        Schema::table('fee_collection_items', function (Blueprint $table) {
            $table->foreign('student_service_enrollment_id')
                ->references('id')
                ->on('student_service_enrollments')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('fee_collection_items', function (Blueprint $table) {
            $table->dropForeign(['student_service_enrollment_id']);
        });

        Schema::table('fee_due_items', function (Blueprint $table) {
            $table->dropForeign(['student_service_enrollment_id']);
            $table->dropColumn('student_service_enrollment_id');
        });
    }
};
