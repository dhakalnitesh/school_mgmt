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
        Schema::create('transport_stations', function (Blueprint $table) {
            $table->id();

            $table->string('name')->nullable();
            $table->time('arrival_time')->nullable();

            $table->string('status')->default('active');

            $table->string('remarks')->nullable();
            $table->decimal('fee', 10, 2)->nullable();
            
            $table->foreignId('route_id')
                ->constrained('transport_routes')
                ->cascadeOnDelete();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transport_stations');
    }
};