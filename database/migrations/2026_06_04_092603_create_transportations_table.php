<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transportations', function (Blueprint $table) {

            $table->id();

            $table->string('name')->nullable();

            $table->foreignId('route_id')
                ->nullable()
                ->constrained('transport_routes')
                ->nullOnDelete();

            $table->foreignId('student_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();

            $table->string('start_miti')->nullable(); 
            $table->string('end_miti')->nullable();

            $table->time('pick_up_time')->nullable();
            $table->time('drop_time')->nullable();

            $table->boolean('status')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transportations');
    }
};
