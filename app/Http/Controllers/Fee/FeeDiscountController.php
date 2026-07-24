<?php

namespace App\Http\Controllers\Fee;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Fee\FeeDiscount;
use App\Models\StudentCategory;
use App\Models\StudentType;
use Illuminate\Http\Request;
use Inertia\Inertia;

class FeeDiscountController extends Controller
{
    public function index(Request $request)
    {
        $query = FeeDiscount::with(['studentCategory', 'studentType', 'academicYear']);

        if ($request->search) {
            $q = $request->search;
            $query->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%");
            });
        }

        return Inertia::render('Fee/Discount/Index', [
            'feeDiscounts' => $query->latest()->paginate($request->integer('per_page', 10))->withQueryString(),
            'studentCategories' => StudentCategory::where('is_active', true)->get(),
            'studentTypes' => StudentType::where('is_active', true)->get(),
            'academicYears' => AcademicYear::orderByDesc('name')->get(['id', 'name']),
            'filters' => $request->only(['search', 'per_page']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:fee_discounts,name',
            'type' => 'required|in:percentage,flat',
            'value' => 'required|numeric|min:0',
            'student_category_id' => 'nullable|exists:student_categories,id',
            'student_type_id' => 'nullable|exists:student_types,id',
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'is_active' => 'boolean',
        ]);

        FeeDiscount::create($validated);

        return back()->with('success', 'Fee discount created successfully.');
    }

    public function update(Request $request, FeeDiscount $discount)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:fee_discounts,name,' . $discount->id,
            'type' => 'required|in:percentage,flat',
            'value' => 'required|numeric|min:0',
            'student_category_id' => 'nullable|exists:student_categories,id',
            'student_type_id' => 'nullable|exists:student_types,id',
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'is_active' => 'boolean',
        ]);

        $discount->update($validated);

        return back()->with('success', 'Fee discount updated successfully.');
    }

    public function destroy(FeeDiscount $discount)
    {
        $discount->delete();

        return back()->with('success', 'Fee discount deleted successfully.');
    }
}
