<?php

namespace App\Http\Controllers;

use Anuzpandey\LaravelNepaliDate\LaravelNepaliDate;
use App\Models\AcademicYear;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AcademicYearController extends Controller
{

    public function index(Request $request)
    {
        $academicYears = AcademicYear::query()

            ->when($request->search, function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%');
            })

            ->when($request->start_date, function ($q) use ($request) {
                $q->whereDate('start_miti', '>=', $request->start_date);
            })

            ->when($request->end_date, function ($q) use ($request) {
                $q->whereDate('end_miti', '<=', $request->end_date);
            })

            ->latest()
            ->paginate($request->per_page ?? 10)
            ->withQueryString();

        return inertia('AcademicYear/Index', [
            'academicYears' => $academicYears,

            'filters' => [
                'search' => $request->search,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'per_page' => $request->per_page ?? 10,
            ],
        ]);
    }
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|unique:academic_years,name',
            'start_miti' => 'required',
            'end_miti' => 'required',
            'number_of_terms' => 'required|integer|min:1|max:12',
        ]);
        $startDate = LaravelNepaliDate::from($request->start_miti)->toEnglishDate();
        $endDate = LaravelNepaliDate::from($request->end_miti)->toEnglishDate();

        $isActive = $request->boolean('is_active');

        if ($isActive) {
            AcademicYear::query()->update([
                'is_active' => false,
            ]);
        }

        AcademicYear::create([
            'name' => $request->name,
            'start_miti' => $request->start_miti,
            'end_miti' => $request->end_miti,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'is_active' => $isActive,
            'number_of_terms' => $request->number_of_terms,
        ]);

        return back()->with('success', 'Academic year created successfully.');
    }

    public function update(Request $request, AcademicYear $academicYear)
    {

        $request->validate([
            'name' => [
                'required',
                Rule::unique('academic_years', 'name')->ignore($academicYear->id),
            ],
            'start_miti' => 'required',
            'end_miti' => 'required',
            'number_of_terms' => 'required|integer|min:1|max:12',
        ]);
        $startDate = LaravelNepaliDate::from($request->start_miti)->toEnglishDate();
        $endDate = LaravelNepaliDate::from($request->end_miti)->toEnglishDate();

        $isActive = $request->boolean('is_active');

        if ($isActive) {
            AcademicYear::where('id', '!=', $academicYear->id)
                ->update([
                    'is_active' => false,
                ]);
        }

        $academicYear->update([
            'name' => $request->name,
            'start_miti' => $request->start_miti,
            'end_miti' => $request->end_miti,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'is_active' => $isActive,
            'number_of_terms' => $request->number_of_terms,
        ]);

        return back()->with('success', 'Academic year updated successfully.');
    }
}
