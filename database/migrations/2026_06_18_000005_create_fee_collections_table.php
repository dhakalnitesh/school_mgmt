<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_collections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->string('receipt_no')->unique();
            $table->date('payment_date_ad');
            $table->string('payment_date_bs');
            $table->enum('payment_method', ['cash', 'bank', 'online'])->default('cash');
            $table->decimal('total_paid', 10, 2);
            $table->text('remarks')->nullable();
            $table->foreignId('collected_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_collections');
    }
};
