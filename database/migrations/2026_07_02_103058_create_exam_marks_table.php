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
        Schema::create('exam_marks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('exam_schedule_subject_id')
                ->constrained('exam_schedule_subjects')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->foreignId('student_id')
                ->constrained('students')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->decimal('marks_obtained_th', 5, 2)->nullable();
            $table->decimal('marks_obtained_pr', 5, 2)->nullable();

            $table->boolean('is_absent')->default(false);

            $table->text('remarks')->nullable();

            $table->foreignId('entered_by')
                ->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(
                ['exam_schedule_subject_id', 'student_id'],
                'exam_marks_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_marks');
    }
};