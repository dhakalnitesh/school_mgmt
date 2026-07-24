<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Exam\ExamMark;
use App\Models\Exam\ExamSchedule;
use App\Models\Exam\ExamScheduleSubject;
use App\Models\Grade;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAcademicRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Illuminate\Validation\ValidationException;

class ExamMarkController extends Controller
{
    public function index(Request $request)
    {
        // Server-side validation when Apply button is clicked
        $validationErrors = [];
        if ($request->hasAny(['academic_year_id', 'grade_id', 'section_id', 'schedule_id', 'student_id'])) {
            $validator = Validator::make($request->all(), [
                'academic_year_id' => ['required', 'exists:academic_years,id'],
                'grade_id' => ['required', 'exists:grades,id'],
                'section_id' => ['required', 'exists:sections,id'],
                'schedule_id' => ['required', 'exists:exam_schedules,id'],
                'student_id' => ['required', 'exists:students,id'],
            ]);

            if ($validator->fails()) {
                $validationErrors = array_map(fn($messages) => $messages[0], $validator->errors()->toArray());
            }
        }

        $academicYearId = $request->academic_year_id;
        $gradeId = $request->grade_id;
        $sectionId = $request->section_id;
        $studentId = $request->student_id;
        $scheduleId = $request->schedule_id;
        $subjectId = $request->subject_id;

        // Pre-load all reference data — frontend filters client-side (tiny datasets)
        $years = AcademicYear::orderBy('name', 'desc')->get();
        $grades = Grade::with('academicYears')->orderBy('name')->get();
        $sections = Section::with('grades')->orderBy('name')->get();
        $schedules = ExamSchedule::with(['examType', 'grade', 'academicYear'])->where('is_published',true)
            ->orderBy('created_at', 'desc')
            ->get();

        $schedule = $scheduleId
            ? ExamSchedule::with(['examType', 'grade', 'academicYear'])->find($scheduleId)
            : null;

        // Enrollments for student search
        $enrollments = [];
        if ($academicYearId && $gradeId && $sectionId) {
            $records = StudentAcademicRecord::with('student')
                ->where('academic_year_id', $academicYearId)
                ->where('grade_id', $gradeId)
                ->where('section_id', $sectionId)
                ->where('status', 'active')
                ->orderBy('roll_no')
                ->get();

            $enrollments = $records->map(fn($rec) => [
                'id' => $rec->student_id,
                'name' => $rec->student->name,
                'student_code' => $rec->student->student_code,
                'roll_no' => $rec->roll_no,
            ]);
        }

        // Schedule subjects (for subject searchable dropdown)
        $scheduleSubjects = $schedule
            ? ExamScheduleSubject::with('subject')
                ->where('exam_schedule_id', $schedule->id)
                ->get()
                ->map(fn($ess) => [
                    'subject_id' => $ess->subject_id,
                    'subject_name' => $ess->subject->name,
                    'full_marks_th' => $ess->full_marks_th,
                    'pass_marks_th' => $ess->pass_marks_th,
                    'full_marks_pr' => $ess->full_marks_pr,
                    'pass_marks_pr' => $ess->pass_marks_pr,
                ])
            : [];

        // Student marks (loaded when Apply button clicked)
        $studentMarks = [];
        $selectedStudentInfo = null;

        if ($schedule && $studentId) {
            $subjectsQuery = ExamScheduleSubject::with('subject')
                ->where('exam_schedule_id', $schedule->id);

            if ($subjectId) {
                $subjectsQuery->where('subject_id', $subjectId);
            }

            $filteredSubjects = $subjectsQuery->get();
            $essIds = $filteredSubjects->pluck('id');
            $existingMarks = ExamMark::whereIn('exam_schedule_subject_id', $essIds)
                ->where('student_id', $studentId)
                ->get()
                ->keyBy('exam_schedule_subject_id');

            $studentMarks = $filteredSubjects->map(function ($ess) use ($existingMarks) {
                $mark = $existingMarks->get($ess->id);
                return [
                    'subject_id' => $ess->subject_id,
                    'subject_name' => $ess->subject->name,
                    'full_marks_th' => $ess->full_marks_th,
                    'pass_marks_th' => $ess->pass_marks_th,
                    'full_marks_pr' => $ess->full_marks_pr,
                    'pass_marks_pr' => $ess->pass_marks_pr,
                    'marks_obtained_th' => $mark?->marks_obtained_th,
                    'marks_obtained_pr' => $mark?->marks_obtained_pr,
                    'is_absent' => $mark?->is_absent ?? false,
                    'remarks' => $mark?->remarks ?? '',
                ];
            });

            $student = Student::find($studentId, ['id', 'name', 'student_code']);
            if ($student) {
                $selectedStudentInfo = [
                    'id' => $student->id,
                    'name' => $student->name,
                    'student_code' => $student->student_code,
                ];
            }
        }

        $pageData = [
            'years' => $years,
            'grades' => $grades,
            'sections' => $sections,
            'schedules' => $schedules,
            'schedule' => $schedule,
            'scheduleSubjects' => $scheduleSubjects,
            'enrollments' => $enrollments,
            'studentMarks' => $studentMarks,
            'selectedStudentInfo' => $selectedStudentInfo,
            'filters' => $request->only([
                'academic_year_id', 'grade_id', 'section_id',
                'student_id', 'schedule_id', 'subject_id',
            ]),
        ];

        if (!empty($validationErrors)) {
            $pageData['errors'] = $validationErrors;
        }

        return Inertia::render('Exams/Marks/Index', $pageData);
    }

    public function enrollments(Request $request)
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'grade_id' => ['required', 'exists:grades,id'],
            'section_id' => ['required', 'exists:sections,id'],
        ]);

        $records = StudentAcademicRecord::with('student')
            ->where('academic_year_id', $validated['academic_year_id'])
            ->where('grade_id', $validated['grade_id'])
            ->where('section_id', $validated['section_id'])
            ->where('status', 'active')
            ->orderBy('roll_no')
            ->get();

        return response()->json([
            'enrollments' => $records->map(fn($rec) => [
                'id' => $rec->student_id,
                'name' => $rec->student->name,
                'student_code' => $rec->student->student_code,
                'roll_no' => $rec->roll_no,
            ]),
        ]);
    }

    public function scheduleSubjectsList($scheduleId)
    {
        $subjects = ExamScheduleSubject::with('subject')
            ->where('exam_schedule_id', $scheduleId)
            ->get()
            ->map(fn($ess) => [
                'subject_id' => $ess->subject_id,
                'subject_name' => $ess->subject->name,
                'full_marks_th' => $ess->full_marks_th,
                'pass_marks_th' => $ess->pass_marks_th,
                'full_marks_pr' => $ess->full_marks_pr,
                'pass_marks_pr' => $ess->pass_marks_pr,
            ]);

        return response()->json(['subjects' => $subjects]);
    }

    public function studentMarks(Request $request, $scheduleId, $studentId)
    {
        $scheduleSubjects = ExamScheduleSubject::with('subject')
            ->where('exam_schedule_id', $scheduleId)
            ->get();

        $essIds = $scheduleSubjects->pluck('id');
        $existingMarks = ExamMark::whereIn('exam_schedule_subject_id', $essIds)
            ->where('student_id', $studentId)
            ->get()
            ->keyBy('exam_schedule_subject_id');

        $marks = $scheduleSubjects->map(function ($ess) use ($existingMarks) {
            $mark = $existingMarks->get($ess->id);
            return [
                'subject_id' => $ess->subject_id,
                'subject_name' => $ess->subject->name,
                'full_marks_th' => $ess->full_marks_th,
                'pass_marks_th' => $ess->pass_marks_th,
                'full_marks_pr' => $ess->full_marks_pr,
                'pass_marks_pr' => $ess->pass_marks_pr,
                'marks_obtained_th' => $mark?->marks_obtained_th,
                'marks_obtained_pr' => $mark?->marks_obtained_pr,
                'is_absent' => $mark?->is_absent ?? false,
                'remarks' => $mark?->remarks ?? '',
            ];
        });

        return response()->json(['marks' => $marks]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'grade_id' => ['required', 'exists:grades,id'],
            'section_id' => ['required', 'exists:sections,id'],
            'exam_schedule_id' => ['required', 'exists:exam_schedules,id'],
            'student_id' => ['required', 'exists:students,id'],
            'marks' => ['required', 'array'],
            'marks.*.subject_id' => ['required', 'exists:subjects,id'],
            'marks.*.marks_obtained_th' => ['nullable', 'numeric', 'min:0'],
            'marks.*.marks_obtained_pr' => ['nullable', 'numeric', 'min:0'],
            'marks.*.is_absent' => ['boolean'],
            'marks.*.remarks' => ['nullable', 'string', 'max:500'],
        ]);

        // Verify the student is actively enrolled in the given grade/section this academic year
        $enrolled = StudentAcademicRecord::where('student_id', $validated['student_id'])
            ->where('academic_year_id', $validated['academic_year_id'])
            ->where('grade_id', $validated['grade_id'])
            ->where('section_id', $validated['section_id'])
            ->where('status', 'active')
            ->exists();

        if (!$enrolled) {
            throw ValidationException::withMessages([
                'student_id' => 'The selected student is not actively enrolled in this grade/section for the selected academic year.',
            ]);
        }

        // Load all schedule subjects once, keyed by subject_id
        $scheduleSubjects = ExamScheduleSubject::where('exam_schedule_id', $validated['exam_schedule_id'])
            ->get()
            ->keyBy('subject_id');

        foreach ($validated['marks'] as $i => $markData) {
            $scheduleSubject = $scheduleSubjects->get($markData['subject_id']);
            if (!$scheduleSubject) continue;

            if (is_numeric($markData['marks_obtained_th']) && (float) $markData['marks_obtained_th'] > $scheduleSubject->full_marks_th) {
                throw ValidationException::withMessages([
                    "marks.{$i}.marks_obtained_th" => "Theory marks cannot exceed {$scheduleSubject->full_marks_th}."
                ]);
            }

            if (is_numeric($markData['marks_obtained_pr']) && $scheduleSubject->full_marks_pr &&
                (float) $markData['marks_obtained_pr'] > $scheduleSubject->full_marks_pr) {
                throw ValidationException::withMessages([
                    "marks.{$i}.marks_obtained_pr" => "Practical marks cannot exceed {$scheduleSubject->full_marks_pr}."
                ]);
            }
        }

        DB::transaction(function () use ($validated, $scheduleSubjects) {
            foreach ($validated['marks'] as $markData) {
                $scheduleSubject = $scheduleSubjects->get($markData['subject_id']);
                if (!$scheduleSubject) continue;

                $isAbsent = $markData['is_absent'] ?? false;
                ExamMark::updateOrCreate(
                    [
                        'exam_schedule_subject_id' => $scheduleSubject->id,
                        'student_id' => $validated['student_id'],
                    ],
                    [
                        'marks_obtained_th' => $isAbsent ? null : ($markData['marks_obtained_th'] ?? null),
                        'marks_obtained_pr' => $isAbsent ? null : ($markData['marks_obtained_pr'] ?? null),
                        'is_absent' => $isAbsent,
                        'remarks' => $markData['remarks'] ?? null,
                        'entered_by' => auth()->id(),
                    ]
                );
            }
        });

        return redirect()->route('exam.marks.index', [
            'academic_year_id' => $validated['academic_year_id'],
            'grade_id' => $validated['grade_id'],
            'section_id' => $validated['section_id'],
            'schedule_id' => $validated['exam_schedule_id'],
            'student_id' => $validated['student_id'],
        ])->with('success', 'Marks saved successfully.');
    }
}
