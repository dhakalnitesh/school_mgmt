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
        Schema::table('student_service_enrollments', function (Blueprint $table) {
            $table->date('effective_from_ad')->nullable()->after('effective_from_bs');
            $table->date('effective_to_ad')->nullable()->after('effective_to_bs');
        });
    }

    public function down(): void
    {
        Schema::table('student_service_enrollments', function (Blueprint $table) {
            $table->dropColumn(['effective_from_ad', 'effective_to_ad']);
        });
    }
};
