<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transportations', function (Blueprint $table) {
            $table->foreignId('station_id')
                ->nullable()
                ->after('route_id')
                ->constrained('transport_stations')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('transportations', function (Blueprint $table) {
            $table->dropForeign(['station_id']);
            $table->dropColumn('station_id');
        });
    }
};
