<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('student_previous_school_records', function (Blueprint $table) {

            $table->id();

            $table->foreignId('student_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('previous_school')->nullable();

            $table->string('last_class')->nullable();

            $table->string('certificate')->nullable();

            $table->string('character_certificate')->nullable();

            $table->decimal('gpa', 4, 2)->nullable();

            $table->string('school_address')->nullable();

            $table->string('tc_number')->nullable();

            $table->date('leaving_date')->nullable();

            $table->text('remarks')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_previous_school_records');
    }
};