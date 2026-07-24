<?php

namespace App\Http\Controllers;

use App\Http\Requests\Staff\ClassTeacher\StoreRequest;
use App\Http\Requests\Staff\ClassTeacher\UpdateRequest;
use App\Models\AcademicYear;
use App\Models\ClassTeacher;
use App\Models\Grade;
use App\Models\Staff\Staff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ClassTeacherAssignmentController extends Controller
{
    public function index(Request $request)
    {
        $query = ClassTeacher::with([
            'staff:id,name',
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
                    ->orWhereHas('grade', fn($g) => $g->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('section', fn($s) => $s->where('name', 'like', "%{$search}%"));
            });
        });

        $assignments = $query
            ->orderBy('created_at', 'desc')
            ->paginate($request->integer('per_page', 10))
            ->withQueryString();

        return Inertia::render('Staffs/Teachers/ClassTeacherAssignment/Index', [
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

        $sections = collect();
        $existingAssignments = collect();

        if ($academicYearId && $gradeId) {
            $grade = Grade::with('sections')->find($gradeId);
            if ($grade) {
                $sections = $grade->sections;
            }

            $existingAssignments = ClassTeacher::where('academic_year_id', $academicYearId)
                ->where('grade_id', $gradeId)
                ->active()
                ->get(['id', 'section_id', 'staff_id', 'start_date', 'end_date']);
        }

        return Inertia::render('Staffs/Teachers/ClassTeacherAssignment/Create', [
            'academicYears' => AcademicYear::orderBy('name')->get(['id', 'name']),
            'grades' => Grade::with('sections:id,name')
                ->with('academicYears:id')
                ->orderBy('name')
                ->get(['id', 'name']),
            'teachers' => Staff::where('type', 'teaching')->orderBy('name')->get(['id', 'name']),
            'sections' => $sections,
            'existingAssignments' => $existingAssignments,
            'filters' => [
                'academic_year_id' => $academicYearId,
                'grade_id' => $gradeId,
            ],
        ]);
    }

    public function store(StoreRequest $request)
    {
        $data = $request->validated();
        $academicYearId = $data['academic_year_id'];

        try {
            DB::transaction(function () use ($data, $academicYearId) {
                $gradeIds = collect($data['assignments'])->pluck('grade_id')->unique()->values();

                foreach ($gradeIds as $gradeId) {
                    $incomingIds = collect($data['assignments'])
                        ->where('grade_id', $gradeId)
                        ->pluck('id')
                        ->filter()
                        ->unique()
                        ->values()
                        ->toArray();

                    ClassTeacher::where('academic_year_id', $academicYearId)
                        ->where('grade_id', $gradeId)
                        ->active()
                        ->whereNotIn('id', $incomingIds)
                        ->delete();
                }

                foreach ($data['assignments'] as $assignment) {
                    if (empty($assignment['staff_id'])) continue;

                    $payload = [
                        'staff_id' => $assignment['staff_id'],
                        'start_date' => $assignment['start_date'] ?? null,
                        'end_date' => $assignment['end_date'] ?? null,
                    ];

                    if (!empty($assignment['id'])) {
                        ClassTeacher::where('id', $assignment['id'])
                            ->where('academic_year_id', $academicYearId)
                            ->update($payload);
                    } else {
                        $payload['academic_year_id'] = $academicYearId;
                        $payload['grade_id'] = $assignment['grade_id'];
                        $payload['section_id'] = $assignment['section_id'];
                        ClassTeacher::create($payload);
                    }
                }
            });

            return redirect()
                ->route('class-teacher-assignment.create', [
                    'academic_year_id' => $academicYearId,
                    'grade_id' => $data['assignments'][0]['grade_id'] ?? null,
                ])
                ->with('success', 'Class teacher assignments saved successfully.');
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

        $assignment = ClassTeacher::findOrFail($id);

        if ($assignment->status !== 'active') {
            return back()->withErrors(['error' => 'This assignment is already cancelled.']);
        }

        $assignment->update([
            'status' => 'inactive',
            'cancel_reason' => $request->cancel_reason,
            'cancelled_at' => now(),
        ]);

        return back()->with('success', 'Class teacher assignment cancelled successfully.');
    }

    public function update(UpdateRequest $request, $id)
    {
        $assignment = ClassTeacher::findOrFail($id);

        try {
            $assignment->update($request->validated());
            return redirect()
                ->route('class-teacher-assignment.index')
                ->with('success', 'Assignment updated successfully.');
        } catch (\Throwable $e) {
            return back()->withErrors([
                'error' => 'Update failed: ' . $e->getMessage(),
            ]);
        }
    }
}
