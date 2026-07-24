<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('holiday_type')->default('public');
            $table->date('from_date');
            $table->date('to_date');
            $table->string('from_date_bs');
            $table->string('to_date_bs');
            $table->unsignedInteger('total_days')->default(1);
            $table->text('description')->nullable();
            $table->boolean('is_paid')->default(true);
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('holidays');
    }
};
