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
        Schema::table('fee_collection_items', function (Blueprint $table) {
            $table->string('particular_name')->nullable()->after('fee_assignment_id');
            $table->decimal('fee_amount', 10, 2)->default(0)->after('particular_name');
            $table->decimal('due_amount', 10, 2)->default(0)->after('amount_paid');
            $table->boolean('due_clear')->default(true)->after('due_amount');
            $table->boolean('fee_clear')->default(true)->after('due_clear');
            $table->text('narration')->nullable()->after('fee_clear');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fee_collection_items', function (Blueprint $table) {
            $table->dropColumn([
                'particular_name', 'fee_amount', 'due_amount',
                'due_clear', 'fee_clear', 'narration',
            ]);
        });
    }
};
