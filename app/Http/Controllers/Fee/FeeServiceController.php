<?php

namespace App\Http\Controllers\Fee;

use App\Http\Controllers\Controller;
use App\Models\Fee\FeeService;
use App\Models\Fee\FeeType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class FeeServiceController extends Controller
{
    public function index(Request $request)
    {
        $services = FeeService::with('feePlans.academicYear', 'feePlans.grade')
            ->when($request->search, fn($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->latest()
            ->paginate($request->per_page ?? 10)
            ->withQueryString();

        return Inertia::render('Fee/Service/Index', [
            'services' => $services,
            'filters' => $request->only(['search', 'per_page']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:fee_services,name',
            'code' => 'required|string|max:50|unique:fee_services,code',
            'category' => 'nullable|string|max:100',
            'description' => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated) {
            $service = FeeService::create($validated);

            FeeType::updateOrCreate(
                ['code' => $service->code],
                [
                    'name' => $service->name,
                    'frequency' => 'monthly',
                    'is_active' => true,
                    'discountable' => false,
                    'tax_percent' => 0,
                    'refundable' => false,
                    'fineable' => false,
                ]
            );
        });

        return back()->with('success', 'Service created successfully.');
    }

    public function update(Request $request, FeeService $feeService)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:fee_services,name,' . $feeService->id,
            'code' => 'required|string|max:50|unique:fee_services,code,' . $feeService->id,
            'category' => 'nullable|string|max:100',
            'description' => 'nullable|string',
        ]);

        $oldCode = $feeService->code;
        $feeService->update($validated);

        FeeType::where('code', $oldCode)->update([
            'name' => $feeService->name,
            'code' => $feeService->code,
        ]);

        return back()->with('success', 'Service updated successfully.');
    }

    public function destroy(FeeService $feeService)
    {
        $feeService->update(['is_active' => false]);
        FeeType::where('code', $feeService->code)->update(['is_active' => false]);

        return back()->with('success', 'Service deactivated successfully.');
    }

    public function toggleActive(FeeService $feeService)
    {
        $newStatus = !$feeService->is_active;
        $feeService->update(['is_active' => $newStatus]);
        FeeType::where('code', $feeService->code)->update(['is_active' => $newStatus]);

        $label = $newStatus ? 'activated' : 'deactivated';
        return back()->with('success', "Service {$label} successfully.");
    }
}
