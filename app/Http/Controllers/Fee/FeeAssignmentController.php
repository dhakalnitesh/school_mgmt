<?php

namespace App\Http\Controllers\Fee;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Fee\FeeAssignment;
use App\Models\Grade;
use App\Models\Section;
use App\Models\StudentAcademicRecord;
use App\Services\FeeAssignmentService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class FeeAssignmentController extends Controller
{
    public function index(Request $request)
    {
        $query = FeeAssignment::with([
            'student.academicRecords' => fn($q) => $q->with(['grade:id,name', 'section:id,name']),
            'feeType',
            'academicYear',
            'dueItems.feeType',
        ]);

        if ($request->academic_year_id) {
            $query->where('academic_year_id', $request->academic_year_id);
        }

        if ($request->grade_id) {
            $query->whereHas('student.academicRecords', function ($q) use ($request) {
                $q->where('grade_id', $request->grade_id)
                    ->whereColumn('academic_year_id', 'fee_assignments.academic_year_id');
            });
        }

        if ($request->section_id) {
            $query->whereHas('student.academicRecords', function ($q) use ($request) {
                $q->where('section_id', $request->section_id)
                    ->whereColumn('academic_year_id', 'fee_assignments.academic_year_id');
            });
        }

        if ($request->search) {
            $query->whereHas('student', fn($q) => $q->where('name', 'like', "%{$request->search}%")
                ->orWhere('student_code', 'like', "%{$request->search}%"));
        }

        return Inertia::render('Fee/Assignment/Index', [
            'assignments' => $query->latest()->paginate($request->integer('per_page', 10))->withQueryString(),
            'grades' => Grade::orderBy('name')->get(),
            'sections' => Section::orderBy('name')->get(),
            'academicYears' => AcademicYear::orderBy('name')->get(),
            'filters' => $request->only(['search', 'academic_year_id', 'grade_id', 'section_id', 'per_page']),
        ]);
    }

    public function reconcile(Request $request)
    {
        $validated = $request->validate([
            'academic_year_id' => 'required|exists:academic_years,id',
            'grade_id' => 'required|exists:grades,id',
            'section_id' => 'nullable|exists:sections,id',
            'student_id' => 'nullable|exists:students,id',
        ]);

        $service = app(FeeAssignmentService::class);
        $totalCreated = 0;

        if (!empty($validated['student_id'])) {
            $student = \App\Models\Student::find($validated['student_id']);
            if (!$student) {
                return back()->with('error', 'Student not found.');
            }
            $totalCreated = $service->generateForStudent(
                $student,
                $validated['academic_year_id'],
                $validated['grade_id']
            );
        } else {
            $academicRecords = StudentAcademicRecord::with('student')
                ->where('grade_id', $validated['grade_id'])
                ->where('academic_year_id', $validated['academic_year_id'])
                ->when($validated['section_id'] ?? null, fn($q, $id) => $q->where('section_id', $id))
                ->get();

            if ($academicRecords->isEmpty()) {
                return back()->with('error', 'No students found for this grade and academic year.');
            }

            foreach ($academicRecords as $record) {
                $created = $service->generateForStudent(
                    $record->student,
                    $validated['academic_year_id'],
                    $validated['grade_id']
                );
                $totalCreated += $created;
            }
        }

        if ($totalCreated === 0) {
            return back()->with('info', 'All fee assignments are up to date. Nothing to reconcile.');
        }

        return back()->with('success', "{$totalCreated} missing fee record(s) created.");
    }

    public function students(Request $request)
    {
        $validated = $request->validate([
            'academic_year_id' => 'required|exists:academic_years,id',
            'grade_id' => 'required|exists:grades,id',
            'section_id' => 'nullable|exists:sections,id',
        ]);

        $records = StudentAcademicRecord::with('student:id,name,student_code')
            ->where('grade_id', $validated['grade_id'])
            ->where('academic_year_id', $validated['academic_year_id'])
            ->when($validated['section_id'] ?? null, fn($q, $id) => $q->where('section_id', $id))
            ->get()
            ->map(fn($r) => [
                'id' => $r->student_id,
                'name' => $r->student->name,
                'student_code' => $r->student->student_code,
            ]);

        return response()->json($records);
    }
}
