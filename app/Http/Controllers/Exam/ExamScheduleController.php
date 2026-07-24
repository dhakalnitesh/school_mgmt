<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Exam\ExamSchedule;
use App\Models\Exam\ExamType;
use App\Models\Grade;
use App\Models\GradeSubjectMark;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ExamScheduleController extends Controller
{
    public function index(Request $request)
    {
        $schedules = ExamSchedule::with(['examType', 'grade', 'academicYear'])
            ->withExists('marks')
            ->when($request->academic_year_id, fn($q, $v) => $q->where('academic_year_id', $v))
            ->when($request->grade_id, fn($q, $v) => $q->where('grade_id', $v))
            ->when($request->exam_type_id, fn($q, $v) => $q->where('exam_type_id', $v))
            ->latest()
            ->paginate($request->per_page ?? 10)
            ->withQueryString();

        return Inertia::render('Exams/Schedules/Index', [
            'schedules' => $schedules,
            'examTypes' => ExamType::where('is_active', true)->orderBy('sort_order')->get(),
            'grades' => Grade::orderBy('name')->get(),
            'years' => AcademicYear::orderBy('name')->get(),
            'filters' => $request->only(['academic_year_id', 'grade_id', 'exam_type_id', 'per_page']),
        ]);
    }

    public function create(Request $request)
    {
        $academicYearId = $request->academic_year_id;
        $gradeId = $request->grade_id;
        $examTypeId = $request->exam_type_id;

        $subjects = [];
        $scheduleData = null;

        // Pre-load default marks for credit_hours when both filters are set
        $defaultMarks = [];
        if ($academicYearId && $gradeId) {
            $defaultMarks = GradeSubjectMark::where('academic_year_id', $academicYearId)
                ->where('grade_id', $gradeId)
                ->get()
                ->keyBy('subject_id');
        }

        // If all 3 filters are set, check whether a schedule already exists
        if ($academicYearId && $gradeId && $examTypeId) {
            $existing = ExamSchedule::with(['subjects.subject.subjectType'])
                ->where('academic_year_id', $academicYearId)
                ->where('grade_id', $gradeId)
                ->where('exam_type_id', $examTypeId)
                ->first();

            if ($existing) {
                $scheduleData = [
                    'id' => $existing->id,
                    'academic_year_id' => $existing->academic_year_id,
                    'grade_id' => $existing->grade_id,
                    'exam_type_id' => $existing->exam_type_id,
                    'start_date' => $existing->start_date,
                    'end_date' => $existing->end_date,
                    'is_published' => $existing->is_published,
                ];

                $subjects = $existing->subjects->map(function ($sub) use ($defaultMarks) {
                    $mark = $defaultMarks->get($sub->subject_id);
                    return [
                        'subject_id' => $sub->subject_id,
                        'subject_name' => $sub->subject->name,
                        'full_marks_th' => $sub->full_marks_th,
                        'pass_marks_th' => $sub->pass_marks_th,
                        'full_marks_pr' => $sub->full_marks_pr,
                        'pass_marks_pr' => $sub->pass_marks_pr,
                        'credit_hours' => $mark?->credit_hours ?? $sub->subject->subjectType?->credit_hours,
                        'exam_date' => $sub->exam_date,
                    ];
                })->toArray();
            }
        }

        // Fall back to Grade->subjects() defaults when no existing schedule
        if (!$scheduleData && $academicYearId && $gradeId) {
            $grade = Grade::with('subjects.subjectType')->find($gradeId);
            if ($grade && $grade->subjects->isNotEmpty()) {
                $subjects = $grade->subjects->map(function ($subject) use ($defaultMarks) {
                    $mark = $defaultMarks->get($subject->id);
                    return [
                        'subject_id' => $subject->id,
                        'subject_name' => $subject->name,
                        'full_marks_th' => $mark?->full_marks_th ?? 100,
                        'pass_marks_th' => $mark?->pass_marks_th ?? 30,
                        'full_marks_pr' => $mark?->full_marks_pr ?? null,
                        'pass_marks_pr' => $mark?->pass_marks_pr ?? null,
                        'credit_hours' => $mark?->credit_hours ?? $subject->subjectType?->credit_hours,
                        'exam_date' => null,
                    ];
                })->values()->toArray();
            }
        }

        return Inertia::render('Exams/Schedules/Create', [
            'schedule' => $scheduleData,
            'subjects' => $subjects,
            'examTypes' => ExamType::where('is_active', true)->orderBy('sort_order')->get(),
            'grades' => Grade::with('academicYears')->orderBy('name')->get(),
            'years' => AcademicYear::orderBy('name')->get(),
            'filters' => $request->only(['academic_year_id', 'grade_id', 'exam_type_id']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'exam_type_id' => ['required', 'exists:exam_types,id'],
            'grade_id' => ['required', 'exists:grades,id'],
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'start_date' => ['nullable', 'string'],
            'end_date' => ['nullable', 'string'],
            'is_published' => ['boolean'],
            'subjects' => ['required', 'array', 'min:1'],
            'subjects.*.subject_id' => ['required', 'exists:subjects,id'],
            'subjects.*.full_marks_th' => ['required', 'integer', 'min:1'],
            'subjects.*.pass_marks_th' => ['required', 'integer', 'min:0'],
            'subjects.*.full_marks_pr' => ['nullable', 'integer', 'min:0'],
            'subjects.*.pass_marks_pr' => ['nullable', 'integer', 'min:0'],
            'subjects.*.exam_date' => ['required', 'string'],
        ]);

        // Auto-compute start/end dates from subject exam dates
        $examDates = collect($validated['subjects'])->pluck('exam_date')->filter()->sort()->values();
        $startDate = $examDates->first();
        $endDate = $examDates->last();

        $schedule = ExamSchedule::where('exam_type_id', $validated['exam_type_id'])
            ->where('grade_id', $validated['grade_id'])
            ->where('academic_year_id', $validated['academic_year_id'])
            ->first();

        if ($schedule && $schedule->marks()->exists()) {
            return redirect()->back()
                ->with('error', 'Cannot edit schedule after marks have been entered.');
        }

        $wasUpdate = false;

        DB::transaction(function () use ($validated, &$wasUpdate, $startDate, $endDate, $schedule) {
            if ($schedule) {
                $wasUpdate = true;
                $schedule->update([
                    'name' => null,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'is_published' => $validated['is_published'] ?? false,
                ]);
            } else {
                $schedule = ExamSchedule::create([
                    'exam_type_id' => $validated['exam_type_id'],
                    'grade_id' => $validated['grade_id'],
                    'academic_year_id' => $validated['academic_year_id'],
                    'name' => null,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'is_published' => $validated['is_published'] ?? false,
                    'created_by' => auth()->id(),
                ]);
            }

            $schedule->subjects()->delete();

            $defaultMarks = GradeSubjectMark::where('academic_year_id', $validated['academic_year_id'])
                ->where('grade_id', $validated['grade_id'])
                ->get()
                ->keyBy('subject_id');

            foreach ($validated['subjects'] as $subjectData) {
                $mark = $defaultMarks->get($subjectData['subject_id']);
                $schedule->subjects()->create([
                    'subject_id' => $subjectData['subject_id'],
                    'exam_date' => $subjectData['exam_date'],
                    'full_marks_th' => $subjectData['full_marks_th'],
                    'pass_marks_th' => $subjectData['pass_marks_th'],
                    'full_marks_pr' => $subjectData['full_marks_pr'] ?? null,
                    'pass_marks_pr' => $subjectData['pass_marks_pr'] ?? null,
                    'credit_hours' => $mark?->credit_hours,
                ]);
            }
        });

        return redirect()->route('exam.schedules.index')
            ->with('success', $wasUpdate ? 'Exam schedule updated successfully.' : 'Exam schedule created successfully.');
    }

    public function edit(Request $request, $id)
    {
        $schedule = ExamSchedule::with(['subjects.subject.subjectType', 'examType', 'grade', 'academicYear'])
            ->findOrFail($id);

        $academicYearId = $request->academic_year_id ?? $schedule->academic_year_id;
        $gradeId = $request->grade_id ?? $schedule->grade_id;

        $defaultMarks = GradeSubjectMark::where('academic_year_id', $academicYearId)
            ->where('grade_id', $gradeId)
            ->get()
            ->keyBy('subject_id');

        // When query params are provided (user clicked Apply), reload from Grade->subjects()
        if ($request->hasAny(['academic_year_id', 'grade_id'])) {
            $grade = Grade::with('subjects.subjectType')->find($gradeId);
            if ($grade && $grade->subjects->isNotEmpty()) {
                $subjects = $grade->subjects->map(function ($subject) use ($defaultMarks) {
                    $mark = $defaultMarks->get($subject->id);
                    return [
                        'subject_id' => $subject->id,
                        'subject_name' => $subject->name,
                        'full_marks_th' => $mark?->full_marks_th ?? 100,
                        'pass_marks_th' => $mark?->pass_marks_th ?? 30,
                        'full_marks_pr' => $mark?->full_marks_pr ?? null,
                        'pass_marks_pr' => $mark?->pass_marks_pr ?? null,
                        'credit_hours' => $mark?->credit_hours ?? $subject->subjectType?->credit_hours,
                        'exam_date' => null,
                    ];
                })->values()->toArray();
            } else {
                $subjects = [];
            }
        } else {
            $subjects = $schedule->subjects->map(function ($sub) use ($defaultMarks) {
                $mark = $defaultMarks->get($sub->subject_id);
                return [
                    'subject_id' => $sub->subject_id,
                    'subject_name' => $sub->subject->name,
                    'full_marks_th' => $sub->full_marks_th,
                    'pass_marks_th' => $sub->pass_marks_th,
                    'full_marks_pr' => $sub->full_marks_pr,
                    'pass_marks_pr' => $sub->pass_marks_pr,
                    'credit_hours' => $mark?->credit_hours ?? $sub->subject->subjectType?->credit_hours,
                    'exam_date' => $sub->exam_date,
                ];
            });
        }

        return Inertia::render('Exams/Schedules/Create', [
            'schedule' => [
                'id' => $schedule->id,
                'academic_year_id' => $schedule->academic_year_id,
                'grade_id' => $schedule->grade_id,
                'exam_type_id' => $schedule->exam_type_id,
                'start_date' => $schedule->start_date,
                'end_date' => $schedule->end_date,
                'is_published' => $schedule->is_published,
            ],
            'subjects' => $subjects,
            'examTypes' => ExamType::where('is_active', true)->orderBy('sort_order')->get(),
            'grades' => Grade::orderBy('name')->get(),
            'years' => AcademicYear::orderBy('name')->get(),
            'filters' => [],
        ]);
    }

    public function update(Request $request, $id)
    {
        $schedule = ExamSchedule::findOrFail($id);

        if ($schedule->marks()->exists()) {
            return redirect()->back()
                ->with('error', 'Cannot edit schedule after marks have been entered.');
        }

        $validated = $request->validate([
            'exam_type_id' => ['required', 'exists:exam_types,id'],
            'grade_id' => [
                'required',
                'exists:grades,id',
                Rule::unique('exam_schedules')->ignore($id)->where(function ($q) use ($request) {
                    return $q->where('exam_type_id', $request->exam_type_id)
                        ->where('academic_year_id', $request->academic_year_id);
                }),
            ],
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'start_date' => ['nullable', 'string'],
            'end_date' => ['nullable', 'string'],
            'is_published' => ['boolean'],
            'subjects' => ['required', 'array', 'min:1'],
            'subjects.*.subject_id' => ['required', 'exists:subjects,id'],
            'subjects.*.full_marks_th' => ['required', 'integer', 'min:1'],
            'subjects.*.pass_marks_th' => ['required', 'integer', 'min:0'],
            'subjects.*.full_marks_pr' => ['nullable', 'integer', 'min:0'],
            'subjects.*.pass_marks_pr' => ['nullable', 'integer', 'min:0'],
            'subjects.*.exam_date' => ['required', 'string'],
        ]);

        // Auto-compute start/end dates from subject exam dates
        $examDates = collect($validated['subjects'])->pluck('exam_date')->filter()->sort()->values();
        $startDate = $examDates->first();
        $endDate = $examDates->last();

        DB::transaction(function () use ($validated, $schedule, $startDate, $endDate) {
            $schedule->update([
                'exam_type_id' => $validated['exam_type_id'],
                'grade_id' => $validated['grade_id'],
                'academic_year_id' => $validated['academic_year_id'],
                'name' => null,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'is_published' => $validated['is_published'] ?? false,
            ]);

            $schedule->subjects()->delete();

            $defaultMarks = GradeSubjectMark::where('academic_year_id', $validated['academic_year_id'])
                ->where('grade_id', $validated['grade_id'])
                ->get()
                ->keyBy('subject_id');

            foreach ($validated['subjects'] as $subjectData) {
                $mark = $defaultMarks->get($subjectData['subject_id']);
                $schedule->subjects()->create([
                    'subject_id' => $subjectData['subject_id'],
                    'exam_date' => $subjectData['exam_date'] ?? null,
                    'full_marks_th' => $subjectData['full_marks_th'],
                    'pass_marks_th' => $subjectData['pass_marks_th'],
                    'full_marks_pr' => $subjectData['full_marks_pr'] ?? null,
                    'pass_marks_pr' => $subjectData['pass_marks_pr'] ?? null,
                    'credit_hours' => $mark?->credit_hours,
                ]);
            }
        });

        return redirect()->route('exam.schedules.index')
            ->with('success', 'Exam schedule updated successfully.');
    }

    public function togglePublish($id)
    {
        $schedule = ExamSchedule::findOrFail($id);

        if ($schedule->is_published && $schedule->marks()->exists()) {
            return redirect()->back()
                ->with('error', 'Cannot unpublish a schedule that has marks entered.');
        }

        $schedule->update([
            'is_published' => !$schedule->is_published,
        ]);

        $status = $schedule->fresh()->is_published ? 'published' : 'draft';
        return redirect()->route('exam.schedules.index')
            ->with('success', "Exam schedule marked as {$status}.");
    }
}
