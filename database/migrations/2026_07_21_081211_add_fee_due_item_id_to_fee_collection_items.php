<?php

use App\Models\Billing\CollectionItem;
use App\Models\Fee\FeeDueItem;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_collection_items', function (Blueprint $table) {
            $table->foreignId('fee_due_item_id')
                ->nullable()
                ->after('student_service_enrollment_id')
                ->constrained('fee_due_items')
                ->nullOnDelete();

            $table->index('fee_due_item_id');
        });

    }

    public function down(): void
    {
        Schema::table('fee_collection_items', function (Blueprint $table) {
            $table->dropForeign(['fee_due_item_id']);
            $table->dropIndex(['fee_due_item_id']);
            $table->dropColumn('fee_due_item_id');
        });
    }
};
