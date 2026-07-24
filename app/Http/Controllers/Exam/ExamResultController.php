<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Exam\ExamGradeBoundary;
use App\Models\Exam\ExamMark;
use App\Models\Exam\ExamSchedule;
use App\Models\Exam\ExamScheduleSubject;
use App\Models\Grade;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAcademicRecord;
use App\Services\Exam\ExamResultService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;

class ExamResultController extends Controller
{
    public function index(Request $request)
    {
        $validationErrors = [];
        $isApplying = $request->hasAny(['academic_year_id', 'grade_id', 'section_id', 'schedule_id']);
        if ($isApplying) {
            $validator = Validator::make($request->all(), [
                'academic_year_id' => ['required', 'exists:academic_years,id'],
                'grade_id' => ['required', 'exists:grades,id'],
                'section_id' => ['required', 'exists:sections,id'],
                'schedule_id' => ['required', 'exists:exam_schedules,id'],
            ]);

            if ($validator->fails()) {
                $validationErrors = array_map(fn($messages) => $messages[0], $validator->errors()->toArray());
            }
        }

        $academicYearId = $request->academic_year_id;
        $gradeId = $request->grade_id;
        $sectionId = $request->section_id;
        $scheduleId = $request->schedule_id;
        $studentId = $request->student_id;

        $years = AcademicYear::orderBy('name', 'desc')->get();
        $grades = Grade::with('academicYears')->orderBy('name')->get();
        $sections = Section::with('grades')->orderBy('name')->get();

        $schedules = ExamSchedule::with(['examType', 'grade', 'academicYear'])
            ->where('is_published', true)
            ->orderBy('created_at', 'desc')
            ->get();

        $students = [];
        $resultsSummary = [];
        $selectedStudentInfo = null;

        if ($scheduleId && $isApplying && empty($validationErrors)) {
            $schedule = ExamSchedule::find($scheduleId);
            if ($schedule) {
                // Full student list for the searchable dropdown (unpaginated)
                $allStudentRecords = StudentAcademicRecord::with('student')
                    ->where('academic_year_id', $schedule->academic_year_id)
                    ->where('grade_id', $schedule->grade_id)
                    ->when($sectionId, fn($q) => $q->where('section_id', $sectionId))
                    ->where('status', 'active')
                    ->orderBy('roll_no')
                    ->get();
                $students = $allStudentRecords->map(fn($r) => [
                    'id' => $r->student_id,
                    'name' => $r->student->name,
                    'student_code' => $r->student->student_code,
                    'roll_no' => $r->roll_no,
                ]);

                // Restore selected student info
                if ($studentId) {
                    $selectedStudentInfo = $students->firstWhere('id', $studentId);
                }

                // Paginate for results computation
                $paginatedRecords = StudentAcademicRecord::with('student')
                    ->where('academic_year_id', $schedule->academic_year_id)
                    ->where('grade_id', $schedule->grade_id)
                    ->when($sectionId, fn($q) => $q->where('section_id', $sectionId))
                    ->where('status', 'active')
                    ->orderBy('roll_no')
                    ->paginate($request->per_page ?? 50)
                    ->withQueryString();

                $paginatedStudents = $paginatedRecords->map(fn($r) => [
                    'id' => $r->student_id,
                    'name' => $r->student->name,
                    'student_code' => $r->student->student_code,
                    'roll_no' => $r->roll_no,
                ]);

                // When student_id is provided, only compute results for that student
                $targetStudents = $studentId
                    ? $students->where('id', $studentId)->values()
                    : $paginatedStudents;

                // Load all grade boundaries once
                $gradeBoundaries = ExamGradeBoundary::where('is_active', true)->get();

                // Compute results
                $subjects = ExamScheduleSubject::where('exam_schedule_id', $scheduleId)->get();
                $essIds = $subjects->pluck('id');

                $targetStudentIds = collect($targetStudents)->pluck('id');
                $allMarks = ExamMark::whereIn('exam_schedule_subject_id', $essIds)
                    ->whereIn('student_id', $targetStudentIds)
                    ->get()
                    ->groupBy('student_id');

                foreach ($targetStudents as $student) {
                    $studentMarks = $allMarks->get($student['id'], collect([]));

                    $totalObtained = 0;
                    $totalFull = 0;
                    $hasAbsentSubject = false;

                    foreach ($subjects as $subject) {
                        $mark = $studentMarks->firstWhere('exam_schedule_subject_id', $subject->id);
                        $isAbsent = $mark && $mark->is_absent;
                        if ($isAbsent) {
                            $hasAbsentSubject = true;
                        }
                        $obtainedTh = $mark && !$isAbsent ? (float) $mark->marks_obtained_th : 0;
                        $obtainedPr = $mark && !$isAbsent ? (float) $mark->marks_obtained_pr : 0;
                        $totalObtained += $obtainedTh + $obtainedPr;
                        $totalFull += $subject->full_marks_th + ($subject->full_marks_pr ?? 0);
                    }

                    $percentage = $totalFull > 0 ? round(($totalObtained / $totalFull) * 100, 2) : 0;

                    $grade = $gradeBoundaries->first(fn($gb) =>
                        $percentage >= $gb->min_percentage && $percentage <= $gb->max_percentage
                    );

                    $resultsSummary[] = [
                        'student_id' => $student['id'],
                        'name' => $student['name'],
                        'student_code' => $student['student_code'],
                        'total_obtained' => $totalObtained,
                        'total_full' => $totalFull,
                        'percentage' => $percentage,
                        'grade' => $grade?->grade_letter ?? '-',
                        'has_absent' => $hasAbsentSubject,
                    ];
                }
            }
        }

        $gradeBoundariesList = ExamGradeBoundary::where('is_active', true)
            ->orderBy('min_percentage', 'desc')
            ->get(['grade_letter', 'min_percentage', 'max_percentage', 'grade_point', 'is_passing']);

        $pageData = [
            'years' => $years,
            'grades' => $grades,
            'sections' => $sections,
            'schedules' => $schedules,
            'students' => $students,
            'resultsSummary' => $resultsSummary,
            'selectedStudentInfo' => $selectedStudentInfo,
            'schedule' => $scheduleId ? ExamSchedule::with(['examType', 'grade', 'academicYear'])->find($scheduleId) : null,
            'gradeBoundaries' => $gradeBoundariesList,
            'filters' => $request->only([
                'academic_year_id', 'grade_id', 'section_id',
                'schedule_id', 'student_id', 'per_page',
            ]),
        ];

        // Pass pagination metadata when results are loaded
        if (isset($paginatedRecords)) {
            $pageData['pagination'] = $paginatedRecords->toArray();
        }

        if (!empty($validationErrors)) {
            $pageData['errors'] = $validationErrors;
        }

        return Inertia::render('Exams/Results/Index', $pageData);
    }

    public function studentResult(Request $request)
    {
        $scheduleId = $request->route('schedule');
        $studentId = $request->route('student');

        $schedule = ExamSchedule::with(['examType', 'grade', 'academicYear'])
            ->findOrFail($scheduleId);

        $service = new ExamResultService;
        $results = $service->computeSubjectResults($scheduleId, $studentId);

        $student = Student::find($studentId);

        $academicRecord = StudentAcademicRecord::with('section')
            ->where('student_id', $studentId)
            ->where('academic_year_id', $schedule->academic_year_id)
            ->first();

        $grandTotalObtained = $results->sum('total_obtained');
        $grandTotalFull = $results->sum('total_full');
        $overallPercentage = $grandTotalFull > 0
            ? round(($grandTotalObtained / $grandTotalFull) * 100, 2)
            : 0;
        $overallGrade = $service->findGrade($overallPercentage);
        $hasNg = $results->contains(fn($r) => $r['status_text'] === 'NG');

        return Inertia::render('Exams/Results/Show', [
            'student' => $student,
            'schedule' => $schedule,
            'results' => $results,
            'roll_no' => $academicRecord?->roll_no,
            'section_name' => $academicRecord?->section?->name,
            'hasNg' => $hasNg,
            'overall' => [
                'total_obtained' => $grandTotalObtained,
                'total_full' => $grandTotalFull,
                'percentage' => $overallPercentage,
                'grade' => $overallGrade?->grade_letter ?? '-',
                'grade_point' => $overallGrade?->grade_point ?? 0,
            ],
        ]);
    }

    public function print($scheduleId, $studentId)
    {
        $schedule = ExamSchedule::with(['examType', 'grade', 'academicYear'])
            ->findOrFail($scheduleId);

        $service = new ExamResultService;
        $results = $service->computeSubjectResults($scheduleId, $studentId);

        $student = Student::with('parentDetail')->find($studentId);

        $academicRecord = StudentAcademicRecord::with('section')
            ->where('student_id', $studentId)
            ->where('academic_year_id', $schedule->academic_year_id)
            ->first();

        $grandTotalObtained = $results->sum('total_obtained');
        $grandTotalFull = $results->sum('total_full');
        $overallPercentage = $grandTotalFull > 0
            ? round(($grandTotalObtained / $grandTotalFull) * 100, 2)
            : 0;
        $overallGrade = $service->findGrade($overallPercentage);

        $hasNg = $results->contains(fn($r) => $r['status_text'] === 'NG');

        $gradePoints = $results->pluck('grade_point')->filter(fn($gp) => !is_null($gp));
        $gpa = $gradePoints->count() > 0 ? round($gradePoints->sum() / $gradePoints->count(), 2) : 0;

        return Inertia::render('Exams/Results/Print', [
            'student' => $student,
            'schedule' => $schedule,
            'results' => $results,
            'roll_no' => $academicRecord?->roll_no,
            'section_name' => $academicRecord?->section?->name,
            'hasNg' => $hasNg,
            'gpa' => $gpa,
            'overall' => [
                'total_obtained' => $grandTotalObtained,
                'total_full' => $grandTotalFull,
                'percentage' => $overallPercentage,
                'grade' => $overallGrade?->grade_letter ?? '-',
                'grade_point' => $overallGrade?->grade_point ?? 0,
            ],
        ]);
    }

}
