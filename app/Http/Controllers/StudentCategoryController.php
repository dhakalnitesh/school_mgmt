<?php

namespace App\Http\Controllers;

use App\Models\StudentCategory;
use Illuminate\Http\Request;
use Inertia\Inertia;

class StudentCategoryController extends Controller
{
    public function index()
    {
        return Inertia::render('StudentCategory/Index', [
            'studentCategories' => StudentCategory::latest()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:student_categories,name',
            'code' => 'nullable|string|max:20|unique:student_categories,code',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        StudentCategory::create($validated);

        return back()->with('success', 'Student category created successfully.');
    }

    public function update(Request $request, StudentCategory $studentCategory)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:student_categories,name,' . $studentCategory->id,
            'code' => 'nullable|string|max:20|unique:student_categories,code,' . $studentCategory->id,
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $studentCategory->update($validated);

        return back()->with('success', 'Student category updated successfully.');
    }

    public function destroy(StudentCategory $studentCategory)
    {
        $studentCategory->delete();

        return back()->with('success', 'Student category deleted successfully.');
    }
}
