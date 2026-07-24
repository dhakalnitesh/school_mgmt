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
        Schema::create('exam_schedule_subjects', function (Blueprint $table) {
            $table->id();

            $table->foreignId('exam_schedule_id')
                ->constrained('exam_schedules')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->foreignId('subject_id')
                ->constrained('subjects')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->date('exam_date')->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();

            $table->unsignedSmallInteger('full_marks_th');
            $table->unsignedSmallInteger('pass_marks_th');

            $table->unsignedSmallInteger('full_marks_pr')->nullable();
            $table->unsignedSmallInteger('pass_marks_pr')->nullable();

            $table->timestamps();

            $table->unique(
                ['exam_schedule_id', 'subject_id'],
                'exam_schedule_subjects_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_schedule_subjects');
    }
};