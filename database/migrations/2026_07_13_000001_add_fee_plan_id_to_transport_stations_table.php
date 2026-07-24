<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transport_stations', function (Blueprint $table) {
            $table->foreignId('fee_plan_id')
                ->nullable()
                ->after('fee')
                ->constrained('fee_plans')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('transport_stations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('fee_plan_id');
        });
    }
};
