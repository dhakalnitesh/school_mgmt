<?php

namespace App\Http\Controllers;

use App\Http\Requests\Staff\TeacherSubject\StoreRequest;
use App\Http\Requests\Staff\TeacherSubject\UpdateRequest;
use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\Staff\Staff;
use App\Models\TeacherSubjectAssignment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class TeacherSubjectAssignmentController extends Controller
{
    public function index(Request $request)
    {
        $query = TeacherSubjectAssignment::with([
            'staff:id,name',
            'subject:id,name',
            'grade:id,name',
            'section:id,name',
            'academicYear:id,name',
        ]);

        $query->when($request->academic_year_id, function ($q, $id) {
            $q->where('academic_year_id', $id);
        });

        $query->when($request->grade_id, function ($q, $id) {
            $q->where('grade_id', $id);
        });

        $query->when($request->status, function ($q, $status) {
            if ($status === 'active') {
                $q->where('status', 'active');
            } elseif ($status === 'inactive') {
                $q->where('status', 'inactive');
            }
        }, function ($q) {
            $q->where('status', 'active');
        });

        $query->when($request->search, function ($q, $search) {
            $q->where(function ($sub) use ($search) {
                $sub->whereHas('staff', fn($t) => $t->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('subject', fn($s) => $s->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('grade', fn($g) => $g->where('name', 'like', "%{$search}%"));
            });
        });

        $assignments = $query
            ->orderBy('created_at', 'desc')
            ->paginate($request->integer('per_page', 10))
            ->withQueryString();

        return Inertia::render('Staffs/Teachers/SubjectAssignment/Index', [
            'assignments' => $assignments,
            'academicYears' => AcademicYear::orderBy('name')->get(['id', 'name']),
            'grades' => Grade::with('sections:id,name')->orderBy('name')->get(['id', 'name']),
            'teachers' => Staff::where('type', 'teaching')->orderBy('name')->get(['id', 'name']),
            'filters' => [
                'search' => $request->search,
                'academic_year_id' => $request->academic_year_id,
                'grade_id' => $request->grade_id,
                'status' => $request->status ?? 'active',
                'per_page' => $request->integer('per_page', 10),
            ],
        ]);
    }

    public function create(Request $request)
    {
        $academicYearId = $request->academic_year_id;
        $gradeId = $request->grade_id;
        $sectionId = $request->section_id;

        $subjects = collect();
        $sections = collect();
        $existingAssignments = collect();

        if ($academicYearId && $gradeId) {
            $grade = Grade::with(['subjects', 'sections'])->find($gradeId);
            if ($grade) {
                $subjects = $grade->subjects;
                $sections = $grade->sections;
            }

            $existingAssignments = TeacherSubjectAssignment::where('academic_year_id', $academicYearId)
                ->where('grade_id', $gradeId)
                ->active()
                ->when(
                    $sectionId,
                    fn($q) => $q->where('section_id', $sectionId),
                    fn($q) => $q->whereNull('section_id'),
                )
                ->get(['id', 'subject_id', 'staff_id', 'shift', 'start_time', 'end_time', 'start_date', 'end_date', 'credit_hours', 'periods_per_week']);
        }

        return Inertia::render('Staffs/Teachers/SubjectAssignment/Create', [
            'academicYears' => AcademicYear::orderBy('name')->get(['id', 'name']),
            'grades' => Grade::with('sections:id,name')
                ->with('academicYears:id')
                ->orderBy('name')
                ->get(['id', 'name']),
            'teachers' => Staff::where('type', 'teaching')->orderBy('name')->get(['id', 'name']),
            'subjects' => $subjects,
            'sections' => $sections,
            'existingAssignments' => $existingAssignments,
            'filters' => [
                'academic_year_id' => $academicYearId,
                'grade_id' => $gradeId,
                'section_id' => $sectionId,
            ],
        ]);
    }

    public function store(StoreRequest $request)
    {
        $data = $request->validated();
        $academicYearId = $data['academic_year_id'];
        $gradeId = $data['grade_id'];
        $sectionId = $data['section_id'] ?? null;

        try {
            DB::transaction(function () use ($data, $academicYearId, $gradeId, $sectionId) {
                $incomingIds = collect($data['assignments'])
                    ->pluck('id')
                    ->filter()
                    ->unique()
                    ->values()
                    ->toArray();

                TeacherSubjectAssignment::where('academic_year_id', $academicYearId)
                    ->where('grade_id', $gradeId)
                    ->active()
                    ->when(
                        $sectionId,
                        fn($q) => $q->where('section_id', $sectionId),
                        fn($q) => $q->whereNull('section_id'),
                    )
                    ->whereNotIn('id', $incomingIds)
                    ->delete();

                foreach ($data['assignments'] as $assignment) {
                    if (empty($assignment['staff_id'])) continue;

                    $payload = [
                        'staff_id' => $assignment['staff_id'],
                        'subject_id' => $assignment['subject_id'],
                        'shift' => $assignment['shift'] ?? null,
                        'start_time' => $assignment['start_time'] ?? null,
                        'end_time' => $assignment['end_time'] ?? null,
                        'start_date' => $assignment['start_date'] ?? null,
                        'end_date' => $assignment['end_date'] ?? null,
                        'credit_hours' => $assignment['credit_hours'] ?? null,
                        'periods_per_week' => $assignment['periods_per_week'] ?? 1,
                    ];

                    if (!empty($assignment['id'])) {
                        TeacherSubjectAssignment::where('id', $assignment['id'])
                            ->where('academic_year_id', $academicYearId)
                            ->where('grade_id', $gradeId)
                            ->update($payload);
                    } else {
                        $payload['academic_year_id'] = $academicYearId;
                        $payload['grade_id'] = $gradeId;
                        $payload['section_id'] = $sectionId;
                        TeacherSubjectAssignment::create($payload);
                    }
                }
            });

            return redirect()
                ->route('teacher-subject-assignment.create', [
                    'academic_year_id' => $academicYearId,
                    'grade_id' => $gradeId,
                    'section_id' => $sectionId,
                ])
                ->with('success', 'Subject assignments saved successfully.');
        } catch (\Throwable $e) {
            return back()->withErrors([
                'error' => 'Failed to save assignments: ' . $e->getMessage(),
            ]);
        }
    }

    public function cancel(Request $request, $id)
    {
        $request->validate([
            'cancel_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $assignment = TeacherSubjectAssignment::findOrFail($id);

        if ($assignment->status !== 'active') {
            return back()->withErrors(['error' => 'This assignment is already cancelled.']);
        }

        $assignment->update([
            'status' => 'inactive',
            'cancel_reason' => $request->cancel_reason,
            'cancelled_at' => now(),
        ]);

        return back()->with('success', 'Assignment cancelled successfully.');
    }

    public function update(UpdateRequest $request, $id)
    {
        $assignment = TeacherSubjectAssignment::findOrFail($id);

        try {
            $assignment->update($request->validated());
            return redirect()
                ->route('teacher-subject-assignment.index')
                ->with('success', 'Assignment updated successfully.');
        } catch (\Throwable $e) {
            return back()->withErrors([
                'error' => 'Update failed: ' . $e->getMessage(),
            ]);
        }
    }
}
