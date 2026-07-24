<?php

namespace App\Services\Exam;

use App\Models\Exam\ExamGradeBoundary;
use App\Models\Exam\ExamMark;
use App\Models\Exam\ExamScheduleSubject;
use Illuminate\Support\Collection;

class ExamResultService
{
    private Collection $gradeBoundaries;

    public function __construct()
    {
        $this->gradeBoundaries = ExamGradeBoundary::where('is_active', true)->get();
    }

    public function findGrade(float $percentage): ?ExamGradeBoundary
    {
        return $this->gradeBoundaries->first(fn($gb) =>
            $percentage >= $gb->min_percentage && $percentage <= $gb->max_percentage
        );
    }

    public function findGradeByPoint(float $point): ?ExamGradeBoundary
    {
        return $this->gradeBoundaries->first(fn($gb) => $gb->grade_point == $point);
    }

    /**
     * Compute per-subject results for a student in a schedule.
     */
    public function computeSubjectResults(int $scheduleId, int $studentId): Collection
    {
        $subjects = ExamScheduleSubject::with('subject')
            ->where('exam_schedule_id', $scheduleId)
            ->orderBy('exam_date')
            ->get();

        $marks = ExamMark::whereIn('exam_schedule_subject_id', $subjects->pluck('id'))
            ->where('student_id', $studentId)
            ->get()
            ->keyBy('exam_schedule_subject_id');

        return $subjects->map(function ($subject) use ($marks) {
            $mark = $marks->get($subject->id);

            $obtainedTh = $mark ? $mark->marks_obtained_th : null;
            $obtainedPr = $mark ? $mark->marks_obtained_pr : null;
            $isAbsent = $mark ? $mark->is_absent : false;

            $thPercentage = $subject->full_marks_th > 0 ? round(($obtainedTh ?? 0) / $subject->full_marks_th * 100, 2) : 0;
            $thGrade = $this->findGrade($thPercentage);

            $prFull = $subject->full_marks_pr ?? 0;
            $prPercentage = $prFull > 0 ? round(($obtainedPr ?? 0) / $prFull * 100, 2) : 0;
            $prGrade = $prFull > 0 ? $this->findGrade($prPercentage) : null;

            $totalObtained = ($obtainedTh ?? 0) + ($obtainedPr ?? 0);
            $totalFull = $subject->full_marks_th + ($subject->full_marks_pr ?? 0);
            $percentage = $totalFull > 0 ? round(($totalObtained / $totalFull) * 100, 2) : 0;

            $passed = true;
            if ($subject->pass_marks_th && ($obtainedTh ?? 0) < $subject->pass_marks_th) {
                $passed = false;
            }
            if ($subject->pass_marks_pr && ($obtainedPr ?? 0) < $subject->pass_marks_pr) {
                $passed = false;
            }

            $grade = $this->findGrade($percentage);
            $gradeByGpa = $this->findGradeByPoint($grade?->grade_point ?? -1);

            return [
                'subject' => $subject->subject->name,
                'full_marks_th' => $subject->full_marks_th,
                'pass_marks_th' => $subject->pass_marks_th,
                'full_marks_pr' => $subject->full_marks_pr,
                'pass_marks_pr' => $subject->pass_marks_pr,
                'obtained_th' => $obtainedTh,
                'obtained_pr' => $obtainedPr,
                'total_obtained' => $totalObtained,
                'total_full' => $totalFull,
                'percentage' => $percentage,
                'is_absent' => $isAbsent,
                'passed' => $passed,
                'grade' => $grade?->grade_letter ?? '-',
                'grade_point' => $grade?->grade_point ?? 0,
                'theory_grade' => $isAbsent ? 'AB' : ($thGrade?->grade_letter ?? '-'),
                'practical_grade' => $prFull > 0 ? ($isAbsent ? 'AB' : ($prGrade?->grade_letter ?? '-')) : '-',
                'final_grade' => $isAbsent ? 'AB' : ($grade?->grade_letter ?? '-'),
                'status_text' => $isAbsent ? 'AB' : ($passed ? ($gradeByGpa?->grade_letter ?? '-') : 'NG'),
                'credit_hours' => $subject->credit_hours ?? '-',
            ];
        });
    }
}
