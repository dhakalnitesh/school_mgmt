<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {

            $table->id();

            $table->string('vehicle_number')->unique();
            $table->string('vehicle_type'); // bus, van, etc
            $table->unsignedInteger('seat_capacity')->nullable();

            // staff references (optional but recommended)
            $table->foreignId('driver_id')
                ->nullable()->unique()
                ->constrained('staff')
                ->nullOnDelete();

            $table->foreignId('conductor_id')
                ->nullable()->unique()
                ->constrained('staff')
                ->nullOnDelete();
            $table->enum('status', ['active', 'maintenance', 'inactive'])->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
