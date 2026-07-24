<?php

namespace App\Console\Commands;

use App\Models\Grade;
use App\Models\GradeSubjectMark;
use App\Models\Subject;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncExistingGradeSubjectMarks extends Command
{
    protected $signature = 'marks:sync-existing';

    protected $description = 'Backfill missing GradeSubjectMarks for existing grade-subject assignments using SubjectType as template';

    public function handle(): int
    {
        $gradeSubjects = DB::table('grade_subjects')->get();

        if ($gradeSubjects->isEmpty()) {
            $this->warn('No grade-subject assignments found.');
            return self::SUCCESS;
        }

        $bar = $this->output->createProgressBar($gradeSubjects->count());
        $bar->start();

        $created = 0;
        $skipped = 0;

        foreach ($gradeSubjects as $gs) {
            $grade = Grade::with('academicYears')->find($gs->grade_id);
            $subject = Subject::with('subjectType')->find($gs->subject_id);

            if (!$grade || !$subject) {
                $bar->advance();
                continue;
            }

            foreach ($grade->academicYears as $year) {
                $result = GradeSubjectMark::updateOrCreate(
                    [
                        'subject_id' => $gs->subject_id,
                        'grade_id' => $gs->grade_id,
                        'academic_year_id' => $year->id,
                    ],
                    [
                        'subjects_type_id' => $subject->subjectType?->id,
                        'full_marks_th' => $subject->subjectType?->th_fm ?? 0,
                        'pass_marks_th' => $subject->subjectType?->th_pm ?? 0,
                        'full_marks_pr' => $subject->subjectType?->pr_fm,
                        'pass_marks_pr' => $subject->subjectType?->pr_pm,
                        'credit_hours' => $subject->subjectType?->credit_hours,
                        'consider_pm' => true,
                        'grace_marks' => 0,
                    ]
                );

                if ($result->wasRecentlyCreated) {
                    $created++;
                } else {
                    $skipped++;
                }
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("Done! Created: {$created}, Skipped (already existed): {$skipped}");

        return self::SUCCESS;
    }
}
