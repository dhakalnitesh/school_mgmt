<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('fee_collection_items', 'student_service_enrollment_id')) {
            Schema::table('fee_collection_items', function (Blueprint $table) {
                $table->unsignedBigInteger('student_service_enrollment_id')
                    ->nullable()
                    ->after('fee_assignment_id');
            });
        }
    }

    public function down(): void
    {
        Schema::table('fee_collection_items', function (Blueprint $table) {
            $table->dropColumn('student_service_enrollment_id');
        });
    }
};
