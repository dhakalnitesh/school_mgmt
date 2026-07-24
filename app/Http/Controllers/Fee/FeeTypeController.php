<?php

namespace App\Http\Controllers\Fee;

use App\Http\Controllers\Controller;
use App\Models\Fee\FeeType;
use Illuminate\Http\Request;
use Inertia\Inertia;

class FeeTypeController extends Controller
{
    public function index(Request $request)
    {
        $query = FeeType::query();

        if ($request->search) {
            $q = $request->search;
            $query->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('code', 'like', "%{$q}%");
            });
        }

        return Inertia::render('Fee/Type/Index', [
            'feeTypes' => $query->latest()->paginate($request->integer('per_page', 10))->withQueryString(),
            'existingNames' => FeeType::pluck('name'),
            'filters' => $request->only(['search', 'per_page']),
            'canDelete' => $request->user()->can('delete-fee-type'),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:fee_types,name',
            'code' => 'nullable|string|max:20|unique:fee_types,code',
            'description' => 'nullable|string',
            'frequency' => 'required|in:monthly,yearly,one_time,term',
            'tax_percent' => 'nullable|numeric|min:0|max:100',
            'is_active' => 'boolean',
            'refundable' => 'boolean',
            'fineable' => 'boolean',
            'discountable' => 'boolean',
        ]);

        FeeType::create($validated);

        return back()->with('success', 'Fee type created successfully.');
    }

    public function update(Request $request, FeeType $type)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:fee_types,name,' . $type->id,
            'code' => 'nullable|string|max:20|unique:fee_types,code,' . $type->id,
            'description' => 'nullable|string',
            'frequency' => 'required|in:monthly,yearly,one_time,term',
            'tax_percent' => 'nullable|numeric|min:0|max:100',
            'is_active' => 'boolean',
            'refundable' => 'boolean',
            'fineable' => 'boolean',
            'discountable' => 'boolean',
        ]);

        $type->update($validated);

        return back()->with('success', 'Fee type updated successfully.');
    }

    public function destroy(FeeType $type)
    {
        $type->delete();

        return back()->with('success', 'Fee type deleted successfully.');
    }
}
