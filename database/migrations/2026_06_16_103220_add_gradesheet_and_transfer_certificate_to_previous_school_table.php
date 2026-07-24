<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_previous_school_records', function (Blueprint $table) {
            $table->string('gradesheet')->nullable()->after('school_address');
            $table->string('transfer_certificate')->nullable()->after('gradesheet');
        });
    }

    public function down(): void
    {
        Schema::table('student_previous_school_records', function (Blueprint $table) {
            $table->dropColumn(['gradesheet', 'transfer_certificate']);
        });
    }
};
