<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Models\Exam\ExamGradeBoundary;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ExamGradeBoundaryController extends Controller
{
    public function index()
    {
        return Inertia::render('Exams/GradeBoundaries/Index', [
            'gradeBoundaries' => ExamGradeBoundary::orderByDesc('min_percentage')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'grade_letter' => 'required|string|max:5|unique:exam_grade_boundaries,grade_letter',
            'min_percentage' => 'required|numeric|min:0|max:100',
            'max_percentage' => 'required|numeric|min:0|max:100|gte:min_percentage',
            'grade_point' => 'required|numeric|min:0|max:4',
            'is_passing' => 'boolean',
            'is_active' => 'boolean',
        ]);

        ExamGradeBoundary::create($validated);

        return back()->with('success', 'Grade boundary created successfully.');
    }

    public function update(Request $request, ExamGradeBoundary $examGradeBoundary)
    {
        $validated = $request->validate([
            'grade_letter' => 'required|string|max:5|unique:exam_grade_boundaries,grade_letter,' . $examGradeBoundary->id,
            'min_percentage' => 'required|numeric|min:0|max:100',
            'max_percentage' => 'required|numeric|min:0|max:100|gte:min_percentage',
            'grade_point' => 'required|numeric|min:0|max:4',
            'is_passing' => 'boolean',
            'is_active' => 'boolean',
        ]);

        $examGradeBoundary->update($validated);

        return back()->with('success', 'Grade boundary updated successfully.');
    }

    public function destroy(ExamGradeBoundary $examGradeBoundary)
    {
        $examGradeBoundary->delete();

        return back()->with('success', 'Grade boundary deleted successfully.');
    }
}
