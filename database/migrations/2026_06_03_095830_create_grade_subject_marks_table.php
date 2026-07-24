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
        Schema::create('grade_subject_marks', function (Blueprint $table) {

            $table->id();

            $table->foreignId('subject_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('grade_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('academic_year_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('subjects_type_id')
                ->nullable()
                ->constrained('subject_types')
                ->nullOnDelete();

            $table->unsignedSmallInteger('full_marks_th');
            $table->unsignedSmallInteger('pass_marks_th');

            $table->unsignedSmallInteger('full_marks_pr')->nullable();
            $table->unsignedSmallInteger('pass_marks_pr')->nullable();

            $table->decimal('credit_hours', 5, 2)->nullable();

            // Consider pass mark in result calculation
            $table->boolean('consider_pm')->default(true);
            $table->unsignedSmallInteger('grace_marks')->default(0);

            $table->timestamps();

            $table->unique([
                'subject_id',
                'grade_id',
                'academic_year_id'
            ], 'subject_grade_academic_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grade_subject_marks');
    }
};
