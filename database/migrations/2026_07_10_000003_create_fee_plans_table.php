<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_service_id')->constrained('fee_services')->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->decimal('amount', 10, 2);
            $table->string('billing_frequency')->default('monthly');
            $table->string('effective_from_bs')->nullable();
            $table->string('effective_to_bs')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_plans');
    }
};
