<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_plans', function (Blueprint $table) {
            $fkNames = collect(Schema::getForeignKeys('fee_plans'))->pluck('name')->toArray();
            if (in_array('fee_plans_fee_service_id_foreign', $fkNames)) {
                $table->dropForeign(['fee_service_id']);
            }
        });

        Schema::table('fee_plans', function (Blueprint $table) {
            $indexNames = collect(Schema::getIndexes('fee_plans'))->pluck('name')->toArray();
            if (in_array('fee_plans_service_name_month_unique', $indexNames)) {
                $table->dropUnique('fee_plans_service_name_month_unique');
            }
        });

        Schema::table('fee_plans', function (Blueprint $table) {
            if (!Schema::hasColumn('fee_plans', 'academic_year_id')) {
                $table->unsignedBigInteger('academic_year_id');
            }
            if (!Schema::hasColumn('fee_plans', 'grade_id')) {
                $table->unsignedBigInteger('grade_id')->nullable();
            }
        });

        Schema::table('fee_plans', function (Blueprint $table) {
            $existingFks = collect(Schema::getForeignKeys('fee_plans'))->pluck('name')->toArray();
            $existingIndexes = collect(Schema::getIndexes('fee_plans'))->pluck('name')->toArray();

            if (!in_array('fee_plans_academic_year_id_foreign', $existingFks)) {
                $table->foreign('academic_year_id')->references('id')->on('academic_years')->cascadeOnDelete();
            }
            if (!in_array('fee_plans_grade_id_foreign', $existingFks)) {
                $table->foreign('grade_id')->references('id')->on('grades')->cascadeOnDelete();
            }
            if (!in_array('fee_plans_service_year_grade_unique', $existingIndexes)) {
                $table->unique(['fee_service_id', 'academic_year_id', 'grade_id'], 'fee_plans_service_year_grade_unique');
            }
            if (!in_array('fee_plans_fee_service_id_index', $existingIndexes)) {
                $table->index('fee_service_id', 'fee_plans_fee_service_id_index');
            }
            if (!in_array('fee_plans_fee_service_id_foreign', $existingFks)) {
                $table->foreign('fee_service_id')->references('id')->on('fee_services')->cascadeOnDelete();
            }
        });

        Schema::table('student_service_enrollments', function (Blueprint $table) {
            $existingFks = collect(Schema::getForeignKeys('student_service_enrollments'))->pluck('name')->toArray();
            if (!in_array('student_service_enrollments_fee_plan_id_foreign', $existingFks)) {
                $table->foreign('fee_plan_id')->references('id')->on('fee_plans')->onDelete('set null');
            }
        });

        Schema::table('transport_stations', function (Blueprint $table) {
            $existingFks = collect(Schema::getForeignKeys('transport_stations'))->pluck('name')->toArray();
            if (!in_array('transport_stations_fee_plan_id_foreign', $existingFks)) {
                $table->foreign('fee_plan_id')->references('id')->on('fee_plans')->onDelete('set null');
            }
        });
    }

    public function down(): void
    {
        Schema::table('student_service_enrollments', function (Blueprint $table) {
            $table->dropForeign(['fee_plan_id']);
        });

        Schema::table('transport_stations', function (Blueprint $table) {
            $table->dropForeign(['fee_plan_id']);
        });

        Schema::table('fee_plans', function (Blueprint $table) {
            $table->dropForeign(['fee_service_id']);
            $table->dropForeign(['academic_year_id']);
            $table->dropForeign(['grade_id']);
            $table->dropUnique('fee_plans_service_year_grade_unique');
            $table->dropIndex('fee_plans_fee_service_id_index');
            $table->dropColumn(['academic_year_id', 'grade_id']);
            $table->unique(['fee_service_id', 'name', 'effective_from_bs'], 'fee_plans_service_name_month_unique');
            $table->foreign('fee_service_id')->references('id')->on('fee_services')->cascadeOnDelete();
        });
    }
};
