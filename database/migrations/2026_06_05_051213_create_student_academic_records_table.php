<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_academic_records', function (Blueprint $table) {
            $table->id();

            $table->foreignId('student_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('academic_year_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('grade_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('section_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('roll_no', 50)->nullable();

            $table->date('admission_date')->nullable();

            $table->enum('status', [
                'active',
                'promo$ted',
                'transferred',
                'graduated',
                'inactive',
                'dropped'
            ])->default('active');
            $table->date('promotion_date')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();

            // Prevent duplicate records for same academic year
            $table->unique(
                ['student_id', 'academic_year_id'],
                'student_academic_year_unique'
            );


            $table->index(['academic_year_id', 'grade_id']);
            $table->index(['grade_id', 'section_id']);
            $table->index('roll_no');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_academic_records');
    }
};
