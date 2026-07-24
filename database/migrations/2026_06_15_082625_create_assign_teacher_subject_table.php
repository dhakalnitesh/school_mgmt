<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assign_teacher_subject', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->foreignId('grade_id')->constrained('grades')->cascadeOnDelete();
            $table->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->string('start_date')->nullable();
            $table->string('end_date')->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('shift')->nullable();
            $table->decimal('credit_hours')->nullable();
            $table->integer('periods_per_week')->nullable()->default(1);
            $table->string('status', 20)->default('active');
            $table->text('cancel_reason')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->unique(['staff_id', 'subject_id', 'grade_id', 'section_id', 'academic_year_id'], 'staff_subject_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assign_teacher_subject');
    }
};
