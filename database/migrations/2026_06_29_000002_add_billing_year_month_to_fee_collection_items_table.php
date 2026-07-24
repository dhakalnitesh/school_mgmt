<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_collection_items', function (Blueprint $table) {
            $table->unsignedSmallInteger('billing_year')->nullable()->after('fee_assignment_id');
            $table->unsignedTinyInteger('billing_month')->nullable()->after('billing_year');
        });
    }

    public function down(): void
    {
        Schema::table('fee_collection_items', function (Blueprint $table) {
            $table->dropColumn(['billing_year', 'billing_month']);
        });
    }
};
