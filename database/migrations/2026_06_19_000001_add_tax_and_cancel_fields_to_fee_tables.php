<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_types', function (Blueprint $table) {
            $table->decimal('tax_percent', 5, 2)->default(0)->after('frequency')->nullable();
            $table->boolean('refundable')->default(false)->after('is_active')->nullable();
            $table->boolean('fineable')->default(true)->after('refundable')->nullable();
        });

        Schema::table('fee_assignments', function (Blueprint $table) {
            $table->decimal('tax_percent', 5, 2)->default(0)->after('discount_amount')->nullable();
            $table->decimal('tax_amount', 10, 2)->default(0)->after('tax_percent')->nullable();
            $table->boolean('refundable')->default(false)->after('tax_amount')->nullable();
            $table->boolean('fineable')->default(true)->after('refundable')->nullable();
        });

        Schema::table('fee_collections', function (Blueprint $table) {
            $table->timestamp('cancelled_at')->nullable()->after('collected_by')->nullable();
            $table->text('cancellation_reason')->nullable()->after('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete()->after('cancellation_reason')->nullable();
            $table->decimal('refund_amount', 10, 2)->nullable()->default(0)->after('cancelled_by')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('fee_types', function (Blueprint $table) {
            $table->dropColumn(['tax_percent', 'refundable', 'fineable']);
        });

        Schema::table('fee_assignments', function (Blueprint $table) {
            $table->dropColumn(['tax_percent', 'tax_amount', 'refundable', 'fineable']);
        });

        Schema::table('fee_collections', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cancelled_by');
            $table->dropColumn(['cancelled_at', 'cancellation_reason', 'refund_amount']);
        });
    }
};
