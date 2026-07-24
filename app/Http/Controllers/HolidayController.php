<?php

namespace App\Http\Controllers;

use Anuzpandey\LaravelNepaliDate\LaravelNepaliDate;
use App\Models\AcademicYear;
use App\Models\Holidays;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class HolidayController extends Controller
{
    public function index(Request $request)
    {
        $holidays = Holidays::query()
            ->when($request->search, function ($q) use ($request) {
                $q->where(function ($q2) use ($request) {
                    $q2->where('title', 'like', '%' . $request->search . '%')
                        ->orWhere('holiday_type', 'like', '%' . $request->search . '%')
                        ->orWhere('description', 'like', '%' . $request->search . '%');
                });
            })
            ->when($request->academic_year_id, function ($q) use ($request) {
                $q->where('academic_year_id', $request->academic_year_id);
            })
            ->with('academicYear')
            ->latest()
            ->paginate($request->per_page ?? 10)
            ->withQueryString();

        return Inertia::render('Holiday/Index', [
            'holidays' => $holidays,
            'filters' => $request->only(['search', 'academic_year_id', 'per_page']),
            'academicYears' => AcademicYear::all(['id', 'name']),
        ]);
    }

    public function create()
    {
        return Inertia::render('Holiday/Create', [
            'academicYears' => AcademicYear::all(['id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'holiday_type' => 'required|string|max:255',
            'from_date_bs' => 'required|string',
            'to_date_bs' => 'required|string',
            'description' => 'nullable|string',
            'is_paid' => 'boolean',
            'academic_year_id' => 'required|exists:academic_years,id',
        ]);

        $fromAd = LaravelNepaliDate::from($validated['from_date_bs'])->toEnglishDate();
        $toAd = LaravelNepaliDate::from($validated['to_date_bs'])->toEnglishDate();

        $from = new \DateTime($fromAd);
        $to = new \DateTime($toAd);
        $totalDays = $from->diff($to)->days + 1;

        Holidays::create([
            'title' => $validated['title'],
            'holiday_type' => $validated['holiday_type'],
            'from_date' => $fromAd,
            'to_date' => $toAd,
            'from_date_bs' => $validated['from_date_bs'],
            'to_date_bs' => $validated['to_date_bs'],
            'total_days' => $totalDays,
            'description' => $validated['description'] ?? null,
            'is_paid' => $request->boolean('is_paid'),
            'academic_year_id' => $validated['academic_year_id'],
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('holidays.index')->with('success', 'Holiday created successfully.');
    }

    public function show(Holidays $holiday)
    {
        $holiday->load('academicYear', 'createdBy');

        return Inertia::render('Holiday/Show', [
            'holiday' => $holiday,
        ]);
    }

    public function edit(Holidays $holiday)
    {
        return Inertia::render('Holiday/Edit', [
            'holiday' => $holiday,
            'academicYears' => AcademicYear::all(['id', 'name']),
        ]);
    }

    public function update(Request $request, Holidays $holiday)
    {
        $validated = $request->validate([
            'title' => [
                'required',
                'string',
                'max:255',
            ],
            'holiday_type' => 'required|string|max:255',
            'from_date_bs' => 'required|string',
            'to_date_bs' => 'required|string',
            'description' => 'nullable|string',
            'is_paid' => 'boolean',
            'academic_year_id' => 'required|exists:academic_years,id',
        ]);

        $fromAd = LaravelNepaliDate::from($validated['from_date_bs'])->toEnglishDate();
        $toAd = LaravelNepaliDate::from($validated['to_date_bs'])->toEnglishDate();

        $from = new \DateTime($fromAd);
        $to = new \DateTime($toAd);
        $totalDays = $from->diff($to)->days + 1;

        $holiday->update([
            'title' => $validated['title'],
            'holiday_type' => $validated['holiday_type'],
            'from_date' => $fromAd,
            'to_date' => $toAd,
            'from_date_bs' => $validated['from_date_bs'],
            'to_date_bs' => $validated['to_date_bs'],
            'total_days' => $totalDays,
            'description' => $validated['description'] ?? null,
            'is_paid' => $request->boolean('is_paid'),
            'academic_year_id' => $validated['academic_year_id'],
        ]);

        return redirect()->route('holidays.index')->with('success', 'Holiday updated successfully.');
    }

    public function destroy(Holidays $holiday)
    {
        $holiday->delete();

        return back()->with('success', 'Holiday deleted successfully.');
    }
}
