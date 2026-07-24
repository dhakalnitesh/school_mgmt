<?php

namespace Database\Seeders;

use App\Models\Exam\ExamType;
use Illuminate\Database\Seeder;

class ExamTypeSeeder extends Seeder
{
    public function run(): void
    {
        $exams = [
            ['name' => 'First Terminal',   'code' => '1st_term', 'sort_order' => 1],
            ['name' => 'Second Terminal',  'code' => '2nd_term', 'sort_order' => 2],
            ['name' => 'Third Terminal',   'code' => '3rd_term', 'sort_order' => 3],
            ['name' => 'Final Term',       'code' => 'final',    'sort_order' => 4],
        ];

        foreach ($exams as $exam) {
            ExamType::firstOrCreate(
                ['code' => $exam['code']],
                $exam
            );
        }
    }
}