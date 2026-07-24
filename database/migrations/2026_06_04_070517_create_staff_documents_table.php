<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();

            $table->string('passport_photo')->nullable();
            $table->string('citizenship_front_photo')->nullable();
            $table->string('citizenship_back_photo')->nullable();
            $table->string('police_verification_certificate')->nullable();
            $table->string('character_certificate')->nullable();
            $table->string('resume_cv')->nullable();

            $table->string('secondary_marksheet')->nullable();
            $table->string('higher_secondary_marksheet')->nullable();
            $table->string('bachelor_certificate')->nullable();
            $table->string('master_certificate')->nullable();
            $table->string('experience_certificate')->nullable();

            $table->string('teaching_license')->nullable();
            $table->string('appointment_letter')->nullable();
            $table->string('contract_document')->nullable();
            $table->string('medical_certificate')->nullable();
            $table->string('training_certificate')->nullable();
            $table->string('driving_license')->nullable();
            $table->string('pan_card')->nullable();
            $table->string('bank_document')->nullable();

            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_documents');
    }
};
