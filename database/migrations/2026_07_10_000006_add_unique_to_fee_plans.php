<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $keepIds = DB::table('fee_plans')
            ->selectRaw('MIN(id) as id')
            ->groupBy('fee_service_id', 'name', 'effective_from_bs')
            ->pluck('id')
            ->toArray();

        if (!empty($keepIds)) {
            DB::table('fee_plans')->whereNotIn('id', $keepIds)->delete();
        }

        Schema::table('fee_plans', function (Blueprint $table) {
            $table->unique(['fee_service_id', 'name', 'effective_from_bs'], 'fee_plans_service_name_month_unique');
        });
    }

    public function down(): void
    {
        Schema::table('fee_plans', function (Blueprint $table) {
            $table->dropUnique('fee_plans_service_name_month_unique');
        });
    }
};
