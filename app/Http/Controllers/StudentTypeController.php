<?php

namespace App\Http\Controllers;

use App\Models\StudentType;
use Illuminate\Http\Request;
use Inertia\Inertia;

class StudentTypeController extends Controller
{
    public function index()
    {
        return Inertia::render('StudentType/Index', [
            'studentTypes' => StudentType::latest()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:student_types,name',
            'code' => 'nullable|string|max:20|unique:student_types,code',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        StudentType::create($validated);

        return back()->with('success', 'Student type created successfully.');
    }

    public function update(Request $request, StudentType $studentType)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:student_types,name,' . $studentType->id,
            'code' => 'nullable|string|max:20|unique:student_types,code,' . $studentType->id,
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $studentType->update($validated);

        return back()->with('success', 'Student type updated successfully.');
    }

    public function destroy(StudentType $studentType)
    {
        $studentType->delete();

        return back()->with('success', 'Student type deleted successfully.');
    }
}
