<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\GradeSubjectMark;
use App\Models\AcademicYear;
use App\Models\Grade;

class GradeSubjectMarkController extends Controller
{
   public function index(Request $request)
{
    $academicYearId = $request->academic_year_id;
    $gradeId = $request->grade_id;
    $perPage = $request->per_page ?? 10;

    $marks = GradeSubjectMark::query()
        ->with(['subject.subjectType'])

        // FILTER: Academic Year
        ->when($academicYearId, function ($q) use ($academicYearId) {
            $q->where('academic_year_id', $academicYearId);
        })

        // FILTER: Grade
        ->when($gradeId, function ($q) use ($gradeId) {
            $q->where('grade_id', $gradeId);
        })

        ->orderBy('subject_id')
        ->paginate($perPage)
        ->withQueryString();

    return Inertia::render('GradeSubjectMarks/Index', [
        'marks' => $marks,

        'years' => AcademicYear::orderBy('name')->get(),

        'grades' => Grade::with('academicYears')->orderBy('name')->get(),

        'filters' => [
            'academic_year_id' => $academicYearId,
            'grade_id' => $gradeId,
            'per_page' => $perPage,
        ],
    ]);
}
    public function create(Request $request)
    {
        $academicYearId = $request->academic_year_id;
        $gradeId = $request->grade_id;

        $subjects = [];

        if ($academicYearId && $gradeId) {
            $subjects = GradeSubjectMark::with('subject')
                ->where('academic_year_id', $academicYearId)
                ->where('grade_id', $gradeId)
                ->get()
                ->map(function ($mark) {
                    return [
                        'id' => $mark->subject_id,
                        'name' => $mark->subject->name,
                        'credit_hour' => $mark->credit_hours ?? 0,
                        'theory_fm' => $mark->full_marks_th,
                        'theory_pm' => $mark->pass_marks_th,
                        'practical_fm' => $mark->full_marks_pr ?? 0,
                        'practical_pm' => $mark->pass_marks_pr ?? 0,
                    ];
                });
        }

        return Inertia::render('GradeSubjectMarks/Create', [

            'subjects' => $subjects,

            'years' => AcademicYear::all(),

            'grades' => Grade::with('academicYears')->get(),

            'filters' => [
                'academic_year_id' => $academicYearId,
                'grade_id' => $gradeId,
            ],
        ]);
    }

    
   public function storeOrUpdate(Request $request)
{
    $data = $request->validate([
        'academic_year_id' => ['required', 'exists:academic_years,id'],
        'grade_id' => ['required', 'exists:grades,id'],

        'subjects' => ['required', 'array'],

        'subjects.*.subject_id' => ['required', 'exists:subjects,id'],
        'subjects.*.credit_hour' => ['nullable', 'numeric'],

        'subjects.*.theory_fm' => ['nullable', 'numeric'],
        'subjects.*.theory_pm' => ['nullable', 'numeric'],

        'subjects.*.practical_fm' => ['nullable', 'numeric'],
        'subjects.*.practical_pm' => ['nullable', 'numeric'],
    ]);
// dd($data);
    foreach ($data['subjects'] as $subject) {

        $data=GradeSubjectMark::updateOrCreate(
            [
                'subject_id' => $subject['subject_id'],
                'grade_id' => $data['grade_id'],
                'academic_year_id' => $data['academic_year_id'],
            ],
            [
                'credit_hours' => $subject['credit_hour'],

                'full_marks_th' => $subject['theory_fm'],
                'pass_marks_th' => $subject['theory_pm'],

                'full_marks_pr' => $subject['practical_fm'],
                'pass_marks_pr' => $subject['practical_pm'],
            ]
        );
        // dd($data);
    }

    return back()->with('success', 'Saved successfully');
}
}
