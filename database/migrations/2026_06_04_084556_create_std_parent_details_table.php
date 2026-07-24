<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('std_parent_details', function (Blueprint $table) {

            $table->id();

            $table->foreignId('student_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('father_name')->nullable();
            $table->string('father_number', 20)->nullable();
            $table->string('father_occupation')->nullable();
            $table->string('mother_name')->nullable();
            $table->string('mother_number', 20)->nullable();
            $table->string('mother_occupation')->nullable();
            $table->string('guardian_name')->nullable();
            $table->string('parent_email')->nullable();
            $table->string('guardian_contact_number',20)->nullable();
                        // Additional info
                        $table->string('guardian_occupation')->nullable();
            $table->foreignId('province_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('district_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('municipal_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();
            $table->string('ward')->nullable();
            $table->string('tole')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('std_parent_details');
    }
};
