<?php

namespace App\Http\Controllers;

use App\Models\LeaveType;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LeaveTypeController extends Controller
{
    public function index(Request $request)
    {
        $leaveTypes = LeaveType::query()
            ->when($request->search, function ($q) use ($request) {
                $q->where(function ($q2) use ($request) {
                    $q2->where('name', 'like', '%' . $request->search . '%')
                        ->orWhere('code', 'like', '%' . $request->search . '%');
                });
            })
            ->when($request->applies_to, function ($q) use ($request) {
                $q->where('applies_to', $request->applies_to);
            })
            ->latest()
            ->paginate($request->per_page ?? 10)
            ->withQueryString();

        return Inertia::render('Leave/Type/Index', [
            'leaveTypes' => $leaveTypes,
            'filters' => $request->only(['search', 'applies_to', 'per_page']),
        ]);
    }

    public function create()
    {
        return Inertia::render('Leave/Type/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'code' => 'required|string|max:20|unique:leave_types,code',
            'applies_to' => 'required|in:staff,student,both',
            'days_per_year' => 'nullable|integer|min:1',
            'is_paid' => 'boolean',
            'is_active' => 'boolean',
            'color' => 'required|string|max:7',
            'description' => 'nullable|string|max:500',
        ]);

        LeaveType::create($validated);

        return redirect()->route('leave-types.index')->with('success', 'Leave type created successfully.');
    }

    public function edit(LeaveType $leaveType)
    {
        return Inertia::render('Leave/Type/Edit', [
            'leaveType' => $leaveType,
        ]);
    }

    public function update(Request $request, LeaveType $leaveType)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'code' => 'required|string|max:20|unique:leave_types,code,' . $leaveType->id,
            'applies_to' => 'required|in:staff,student,both',
            'days_per_year' => 'nullable|integer|min:1',
            'is_paid' => 'boolean',
            'is_active' => 'boolean',
            'color' => 'required|string|max:7',
            'description' => 'nullable|string|max:500',
        ]);

        $leaveType->update($validated);

        return redirect()->route('leave-types.index')->with('success', 'Leave type updated successfully.');
    }

    public function destroy(LeaveType $leaveType)
    {
        $leaveType->delete();

        return back()->with('success', 'Leave type deleted successfully.');
    }

    public function toggleActive(LeaveType $leaveType)
    {
        $leaveType->update(['is_active' => !$leaveType->is_active]);

        return back()->with('success', 'Leave type status updated.');
    }
}
