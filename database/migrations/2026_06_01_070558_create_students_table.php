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
        Schema::create('students', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->string('student_code')->unique(); // SCH-2026-01-001
            $table->string('registration_no')->unique(); // REG-2026-0001
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            $table->enum('gender', [
                'male',
                'female',
                'other',
            ]);

            $table->string('date_of_birth');
            $table->string('dob_bs')->nullable();
            // Documents
            $table->string('photo')->nullable();
            $table->string('emis_id')->nullable();
            $table->string('document')->nullable();

            $table->foreignId('province_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('district_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('municipal_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ward')->nullable();
            $table->string('tole')->nullable();
            $table->foreignId('cu_province_id')
                ->nullable()
                ->constrained('provinces')
                ->nullOnDelete();

            $table->foreignId('cu_district_id')
                ->nullable()
                ->constrained('districts')
                ->nullOnDelete();

            $table->foreignId('cu_municipal_id')
                ->nullable()
                ->constrained('municipals')
                ->nullOnDelete();

            $table->string('cu_ward')->nullable();
            $table->string('cu_tole')->nullable();

            // Academic Information
            $table->timestamp('registration_date')->useCurrent();


            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
