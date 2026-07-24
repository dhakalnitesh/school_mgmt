<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('grade_id')->constrained()->cascadeOnDelete();
            $table->foreignId('section_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->date('attendance_date');
            $table->string('attendance_date_bs', 10);
            $table->enum('status', ['P', 'A', 'L', 'HD', 'LV']);
            $table->text('remarks')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'attendance_date'], 'unique_student_attendance');
            $table->index('attendance_date', 'student_attendance_date_idx');
            $table->index(['academic_year_id', 'grade_id', 'section_id', 'attendance_date'], 'student_attendance_class_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_attendance');
    }
};
