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
        Schema::create('subject_types', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('th_fm');
            $table->string('th_pm');
            $table->string('pr_fm')->nullable();
            $table->string('pr_pm')->nullable();

            $table->decimal('credit_hours', 5, 2)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subjects_type');
    }
};
