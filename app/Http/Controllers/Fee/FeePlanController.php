<?php

namespace App\Http\Controllers\Fee;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Fee\FeePlan;
use App\Models\Fee\FeeService;
use App\Models\Fee\StudentServiceEnrollment;
use App\Models\Grade;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class FeePlanController extends Controller
{
    public function index(Request $request)
    {
        $transportServiceId = FeeService::where('code', 'TRANSPORT')->value('id');

        $query = FeePlan::with(['feeService', 'academicYear', 'grade'])
            ->where('fee_service_id', '!=', $transportServiceId);

        if ($request->fee_service_id) {
            $query->where('fee_service_id', $request->fee_service_id);
        }

        if ($request->academic_year_id) {
            $query->where('academic_year_id', $request->academic_year_id);
        }

        if ($request->grade_id) {
            $query->where('grade_id', $request->grade_id);
        }

        $plans = $query
            ->when($request->search, fn($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->latest()
            ->paginate($request->per_page ?? 10)
            ->withQueryString();

        return Inertia::render('Fee/Plan/Index', [
            'plans' => $plans,
            'services' => FeeService::where('is_active', true)
                ->where('id', '!=', $transportServiceId)
                ->orderBy('name')
                ->get(['id', 'name']),
            'academicYears' => AcademicYear::orderByDesc('name')->get(['id', 'name', 'start_miti', 'end_miti']),
            'grades' => Grade::orderBy('name')->get(['id', 'name']),
            'academicYearGrades' => DB::table('academic_year_grade')
                ->select('academic_year_id', 'grade_id')
                ->get()
                ->groupBy('academic_year_id')
                ->map(fn($items) => $items->pluck('grade_id')),

            'filters' => $request->only(['search', 'fee_service_id', 'academic_year_id', 'grade_id', 'per_page']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'fee_service_id' => 'required|exists:fee_services,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'grade_id' => 'required|exists:grades,id',
            'amount' => 'required|numeric|min:0',
            'billing_frequency' => 'nullable|in:monthly,term,yearly,one_time',
            'effective_from_bs' => 'nullable|string|max:7',
            'effective_to_bs' => 'nullable|string|max:7',
        ]);

        $transportServiceId = FeeService::where('code', 'TRANSPORT')->value('id');
        if ((int) $validated['fee_service_id'] === (int) $transportServiceId) {
            return back()->with('error', 'Transport plans are managed via Transport Stations.');
        }

        $academicYear = AcademicYear::findOrFail($validated['academic_year_id']);
        $validated['effective_from_bs'] = substr($academicYear->start_miti, 0, 7);
        $validated['effective_to_bs'] = substr($academicYear->end_miti, 0, 7);

        try {
            FeePlan::create($validated);
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                Log::warning('FeePlan creation SQLSTATE[23000]', [
                    'message' => $e->getMessage(),
                    'mysql_errno' => $e->errorInfo[1] ?? null,
                    'data' => $validated,
                ]);
                return back()->withErrors([
                    'academic_year_id' => 'A plan already exists for this service, academic year, and grade combination.',
                ]);
            }
            throw $e;
        }

        return back()->with('success', 'Plan created successfully.');
    }

    public function update(Request $request, FeePlan $feePlan)
    {
        if ($feePlan->effective_status === 'expired') {
            return back()->with('error', 'Cannot edit an expired plan.');
        }

        if ($feePlan->feeService?->code === 'TRANSPORT') {
            return back()->with('error', 'Transport plans are managed via Transport Stations.');
        }

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0',
            'billing_frequency' => 'nullable|in:monthly,term,yearly,one_time',
        ]);

        $feePlan->update($validated);

        return back()->with('success', 'Plan updated successfully.');
    }

    public function toggleActive(FeePlan $feePlan)
    {
        if ($feePlan->effective_status === 'expired') {
            return back()->with('error', 'Cannot modify an expired plan.');
        }

        if ($feePlan->feeService?->code === 'TRANSPORT') {
            return back()->with('error', 'Transport plans are managed via Transport Stations.');
        }

        $newStatus = !$feePlan->is_active;

        if ($newStatus) {
            FeePlan::where('fee_service_id', $feePlan->fee_service_id)
                ->where('academic_year_id', $feePlan->academic_year_id)
                ->where('grade_id', $feePlan->grade_id)
                ->where('id', '!=', $feePlan->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);
        }

        $feePlan->update(['is_active' => $newStatus]);

        $label = $newStatus ? 'activated' : 'deactivated';
        return back()->with('success', "Plan {$label} successfully.");
    }

    public function destroy(FeePlan $feePlan)
    {
        if ($feePlan->effective_status === 'expired') {
            return back()->with('error', 'Cannot delete an expired plan.');
        }

        if ($feePlan->feeService?->code === 'TRANSPORT') {
            return back()->with('error', 'Transport plans are managed via Transport Stations.');
        }

        $enrollmentCount = StudentServiceEnrollment::where('fee_plan_id', $feePlan->id)->count();

        if ($enrollmentCount > 0) {
            return back()->with('error', "Cannot delete. {$enrollmentCount} enrollment(s) use this plan. Deactivate it instead.");
        }

        $feePlan->update([
            'is_active' => false,
            'effective_to_bs' => now()->format('Y-m'),
        ]);

        return back()->with('success', 'Plan deactivated successfully.');
    }
}
