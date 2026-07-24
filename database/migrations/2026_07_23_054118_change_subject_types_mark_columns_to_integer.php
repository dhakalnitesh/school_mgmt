<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subject_types', function (Blueprint $table) {
            $table->unsignedSmallInteger('th_fm')->nullable(false)->change();
            $table->unsignedSmallInteger('th_pm')->nullable(false)->change();
            $table->unsignedSmallInteger('pr_fm')->nullable()->change();
            $table->unsignedSmallInteger('pr_pm')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('subject_types', function (Blueprint $table) {
            $table->string('th_fm')->nullable(false)->change();
            $table->string('th_pm')->nullable(false)->change();
            $table->string('pr_fm')->nullable()->change();
            $table->string('pr_pm')->nullable()->change();
        });
    }
};
