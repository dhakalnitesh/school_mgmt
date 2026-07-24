<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_service_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_service_id')->constrained('fee_services')->cascadeOnDelete();
            $table->foreignId('fee_plan_id')->nullable()->constrained('fee_plans')->nullOnDelete();
            $table->decimal('enrolled_amount', 10, 2)->nullable();
            $table->string('effective_from_bs')->nullable();
            $table->string('effective_to_bs')->nullable();
            $table->enum('status', ['active', 'closed'])->default('active');
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'fee_service_id', 'academic_year_id', 'status'], 'idx_sse_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_service_enrollments');
    }
};
