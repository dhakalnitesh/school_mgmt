<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_types', function (Blueprint $table) {
            $table->enum('frequency', ['monthly', 'yearly', 'one_time', 'term'])->default('monthly')->change();
        });
    }

    public function down(): void
    {
        Schema::table('fee_types', function (Blueprint $table) {
            $table->enum('frequency', ['monthly', 'yearly', 'one_time'])->default('monthly')->change();
        });
    }
};
