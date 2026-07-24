<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transport_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_service_enrollment_id')
                ->constrained('student_service_enrollments')
                ->cascadeOnDelete();
            $table->foreignId('route_id')->nullable()
                ->constrained('transport_routes')
                ->nullOnDelete();
            $table->foreignId('station_id')->nullable()
                ->constrained('transport_stations')
                ->nullOnDelete();
            $table->time('pick_up_time')->nullable();
            $table->time('drop_time')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_assignments');
    }
};
