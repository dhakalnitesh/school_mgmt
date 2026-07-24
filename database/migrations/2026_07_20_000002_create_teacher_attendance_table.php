<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained()->cascadeOnDelete();
            $table->date('attendance_date');
            $table->string('attendance_date_bs', 10);
            $table->enum('status', ['P', 'A', 'L', 'HD', 'LV']);
            $table->text('remarks')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['staff_id', 'attendance_date'], 'unique_teacher_attendance');
            $table->index('attendance_date', 'teacher_attendance_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_attendance');
    }
};
