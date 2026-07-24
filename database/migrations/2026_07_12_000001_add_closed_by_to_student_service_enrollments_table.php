<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_service_enrollments', function (Blueprint $table) {
            $table->foreignId('closed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->after('remarks');
        });
    }

    public function down(): void
    {
        Schema::table('student_service_enrollments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('closed_by');
        });
    }
};
