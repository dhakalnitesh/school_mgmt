<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SubjectTypesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
         DB::table('subject_types')->insertOrIgnore([
            [
                'name' => 'Major',
                'th_fm' => 100,
                'th_pm' => 40,
                'pr_fm' => null,
                'pr_pm' => null,
            ],
            [
                'name' => 'Minor',
                'th_fm' => 100,
                'th_pm' => 40,
                'pr_fm' => null,
                'pr_pm' => null,
            ],
            [
                'name' => 'Optional',
                'th_fm' => 100,
                'th_pm' => 40,
                'pr_fm' => null,
                'pr_pm' => null,
            ],
            [
                'name' => 'major with practical',
                'th_fm' => 80,
                'th_pm' => 32,
                'pr_fm' => 20,
                'pr_pm' => 10,
            ],
            [
                'name' => 'minor with practical',
                'th_fm' => 80,
                'th_pm' =>32 ,
                'pr_fm' => 20,
                'pr_pm' => 10,
            ],
            [
                'name' => 'optional with practical',
                'th_fm' => 80,
                'th_pm' => 32,
                'pr_fm' => 20,
                'pr_pm' => 10,
            ],
        ]);
    }
}

