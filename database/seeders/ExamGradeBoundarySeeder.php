<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ExamGradeBoundarySeeder extends Seeder
{
    public function run(): void
    {
        $boundaries = [
            ['grade_letter' => 'A+', 'min_percentage' => 90.00, 'max_percentage' => 100.00, 'grade_point' => 4.00, 'is_passing' => true,  'is_active' => true],
            ['grade_letter' => 'A',  'min_percentage' => 80.00, 'max_percentage' => 89.99,  'grade_point' => 3.60, 'is_passing' => true,  'is_active' => true],
            ['grade_letter' => 'B+', 'min_percentage' => 70.00, 'max_percentage' => 79.99,  'grade_point' => 3.60, 'is_passing' => true,  'is_active' => true],
            ['grade_letter' => 'B',  'min_percentage' => 60.00, 'max_percentage' => 69.99,  'grade_point' => 3.21, 'is_passing' => true,  'is_active' => true],
            ['grade_letter' => 'C+', 'min_percentage' => 50.00, 'max_percentage' => 59.99,  'grade_point' => 2.40, 'is_passing' => true,  'is_active' => true],
            ['grade_letter' => 'C',  'min_percentage' => 40.00, 'max_percentage' => 49.99,  'grade_point' => 2.00, 'is_passing' => true,  'is_active' => true],
            ['grade_letter' => 'D',  'min_percentage' => 35.00, 'max_percentage' => 39.99,  'grade_point' => 1.60, 'is_passing' => true,  'is_active' => true],
            ['grade_letter' => 'F',  'min_percentage' => 0.00,  'max_percentage' => 34.99,  'grade_point' => 0.00, 'is_passing' => false, 'is_active' => true],
        ];

        foreach ($boundaries as $b) {
            DB::table('exam_grade_boundaries')
                ->updateOrInsert(
                    ['grade_letter' => $b['grade_letter']],
                    $b + ['created_at' => now(), 'updated_at' => now()]
                );
        }
    }
}