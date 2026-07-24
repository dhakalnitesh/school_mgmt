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
        Schema::table('fee_collections', function (Blueprint $table) {
            $table->string('bill_no')->nullable()->after('receipt_no');
            $table->date('from_date')->nullable()->after('bill_no');
            $table->string('from_miti')->nullable()->after('from_date');
            $table->date('to_date')->nullable()->after('from_miti');
            $table->string('to_miti')->nullable()->after('to_date');
            $table->decimal('total_amt', 10, 2)->default(0)->after('total_paid');
            $table->decimal('payment_amt', 10, 2)->default(0)->after('total_amt');
            $table->decimal('net_amount', 10, 2)->default(0)->after('payment_amt');
            $table->decimal('due_amount', 10, 2)->default(0)->after('net_amount');
            $table->boolean('is_due_clear')->default(true)->after('due_amount');
            $table->boolean('is_bill_clear')->default(true)->after('is_due_clear');
            $table->decimal('perv_due_amt', 10, 2)->default(0)->after('is_bill_clear');
            $table->decimal('discount_amount', 10, 2)->default(0)->after('perv_due_amt');
            $table->foreignId('grade_id')->nullable()->constrained()->nullOnDelete()->after('academic_year_id');
            $table->foreignId('section_id')->nullable()->constrained()->nullOnDelete()->after('grade_id');
            $table->string('billing_by')->nullable()->after('collected_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fee_collections', function (Blueprint $table) {
            $table->dropColumn([
                'bill_no', 'from_date', 'from_miti', 'to_date', 'to_miti',
                'total_amt', 'payment_amt', 'net_amount', 'due_amount',
                'is_due_clear', 'is_bill_clear', 'perv_due_amt', 'discount_amount',
                'grade_id', 'section_id', 'billing_by',
            ]);
        });
    }
};
