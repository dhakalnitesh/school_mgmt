<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transport_stations', function (Blueprint $table) {
            $table->renameColumn('arrival_time', 'pickup_time');
            $table->time('drop_time')->nullable()->after('pickup_time');
        });
    }

    public function down(): void
    {
        Schema::table('transport_stations', function (Blueprint $table) {
            $table->renameColumn('pickup_time', 'arrival_time');
            $table->dropColumn('drop_time');
        });
    }
};
