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
    Schema::table('students', function (Blueprint $table) {
        $table->foreignId('student_type_id')
            ->nullable()
            ->constrained('student_types')
            ->nullOnDelete();

        $table->foreignId('student_category_id')
            ->nullable()
            ->constrained('student_categories')
            ->nullOnDelete();
    });
}

public function down(): void
{
    Schema::table('students', function (Blueprint $table) {
        $table->dropForeign(['student_type_id']);
        $table->dropForeign(['student_category_id']);

        $table->dropColumn([
            'student_type_id',
            'student_category_id',
        ]);
    });
}
};
