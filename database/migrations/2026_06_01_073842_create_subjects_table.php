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
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();


            $table->string('name')->unique()->index();
            $table->string('code')->unique()->nullable()->index();
            $table->foreignId('subject_types_id')
                ->nullable()
                ->constrained('subject_types')
                ->nullOnDelete();
    
            $table->timestamps();
           
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subjects');
    }
};
