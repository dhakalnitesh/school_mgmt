<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff', function (Blueprint $table) {
            $table->id();

            $table->enum('type', ['teaching', 'non_teaching'])->default('non_teaching');

            $table->string('employee_code')->nullable()->unique();
            $table->string('name');
            $table->string('email')->nullable()->unique();
            $table->string('phone', 20)->nullable();
            $table->string('id_card')->nullable()->unique();
            $table->string('date_of_birth')->nullable();
            $table->enum('gender', ['male', 'female', 'other'])->nullable();

            $table->foreignId('province_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('district_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('municipal_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ward')->nullable();
            $table->string('tole')->nullable();

            $table->foreignId('cu_province_id')->nullable()->constrained('provinces')->nullOnDelete();
            $table->foreignId('cu_district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->foreignId('cu_municipal_id')->nullable()->constrained('municipals')->nullOnDelete();
            $table->string('cu_ward')->nullable();
            $table->string('cu_tole')->nullable();

            $table->string('position')->nullable();
            $table->string('department')->nullable();
            $table->string('license_no')->nullable();
            $table->string('joining_date')->nullable();
            $table->string('end_date')->nullable();
            $table->integer('experience_years')->nullable();
            $table->enum('employment_type', ['full_time', 'part_time', 'contract', 'temporary'])->default('full_time');

            $table->string('highest_qualification')->nullable();
            $table->string('specialization')->nullable();
            $table->string('university')->nullable();
            $table->year('passing_year')->nullable();

            $table->decimal('basic_salary', 10, 2)->nullable();

            $table->enum('status', ['pending', 'active', 'inactive', 'resigned', 'terminated', 'retired', 'suspended', 'vacation'])->default('pending');
            $table->text('remarks')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff');
    }
};
