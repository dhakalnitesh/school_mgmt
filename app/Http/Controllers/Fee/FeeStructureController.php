<?php

namespace App\Http\Controllers\Fee;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Fee\FeeStructure;
use App\Models\Fee\FeeType;
use App\Models\Grade;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class FeeStructureController extends Controller
{
    public function index(Request $request)
    {
        $query = FeeStructure::with(['feeType', 'grade', 'academicYear']);

        if ($request->search) {
            $q = $request->search;
            $query->where(function ($query) use ($q) {
                $query->whereHas('feeType', fn($q2) => $q2->where('name', 'like', "%{$q}%"))
                    ->orWhereHas('grade', fn($q2) => $q2->where('name', 'like', "%{$q}%"))
                    ->orWhereHas('academicYear', fn($q2) => $q2->where('name', 'like', "%{$q}%"));
            });
        }

        if ($request->fee_type_id) {
            $query->where('fee_type_id', $request->fee_type_id);
        }

        if ($request->grade_id) {
            $query->where('grade_id', $request->grade_id);
        }

        if ($request->academic_year_id) {
            $query->where('academic_year_id', $request->academic_year_id);
        }

        return Inertia::render('Fee/Structure/Index', [
            'feeStructures' => $query->latest()->paginate($request->integer('per_page', 10))->withQueryString(),
            'feeTypes' => FeeType::where('is_active', true)->orderBy('name')->get(),
            'grades' => Grade::with('academicYears')->orderBy('name')->get(),
            'academicYears' => AcademicYear::orderBy('name')->get(),
            'filters' => $request->only(['search', 'fee_type_id', 'grade_id', 'academic_year_id', 'per_page']),
            'canDelete' => $request->user()->can('delete-fee-structure'),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'grade_id' => ['required', 'exists:grades,id'],
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'structures' => ['required', 'array', 'min:1'],
            'structures.*.fee_type_id' => ['required', 'exists:fee_types,id'],
            'structures.*.amount' => ['required', 'numeric', 'min:0'],
        ]);

        $feeTypeIds = collect($request->structures)->pluck('fee_type_id')->toArray();
        if (count($feeTypeIds) !== count(array_unique($feeTypeIds))) {
            return back()->withErrors([
                'structures' => 'Duplicate fee types are not allowed in the same batch.',
            ])->withInput();
        }

        DB::transaction(function () use ($request) {
            foreach ($request->structures as $item) {
                FeeStructure::updateOrCreate(
                    [
                        'fee_type_id' => $item['fee_type_id'],
                        'grade_id' => $request->grade_id,
                        'academic_year_id' => $request->academic_year_id,
                    ],
                    ['amount' => $item['amount']]
                );
            }
        });

        return back()->with('success', count($request->structures) . ' fee structure(s) saved successfully.');
    }

    public function update(Request $request, FeeStructure $structure)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0',
        ]);

        $structure->update($validated);

        return back()->with('success', 'Fee structure updated.');
    }

    public function destroy(FeeStructure $structure)
    {
        $structure->delete();
        return back()->with('success', 'Fee structure deleted.');
    }
}
