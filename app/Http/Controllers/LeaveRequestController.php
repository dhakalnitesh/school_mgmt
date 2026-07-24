<?php

namespace App\Http\Controllers;

use Anuzpandey\LaravelNepaliDate\LaravelNepaliDate;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Staff\Staff;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class LeaveRequestController extends Controller
{
    public function index(Request $request)
    {
        $leaveRequests = LeaveRequest::query()
            ->with(['leaveType', 'reviewer'])
            ->when($request->user_type, function ($q) use ($request) {
                $q->where('user_type', $request->user_type);
            })
            ->when($request->status, function ($q) use ($request) {
                $q->where('status', $request->status);
            })
            ->when($request->leave_type_id, function ($q) use ($request) {
                $q->where('leave_type_id', $request->leave_type_id);
            })
            ->when($request->search, function ($q) use ($request) {
                $search = $request->search;
                $q->where(function ($q2) use ($search, $request) {
                    if ($request->user_type === 'staff') {
                        $q2->whereHas('staff', fn ($q3) => $q3->where('name', 'like', '%' . $search . '%'));
                    } elseif ($request->user_type === 'student') {
                        $q2->whereHas('student', fn ($q3) => $q3->where('name', 'like', '%' . $search . '%'));
                    } else {
                        $q2->orWhereHas('staff', fn ($q3) => $q3->where('name', 'like', '%' . $search . '%'))
                            ->orWhereHas('student', fn ($q3) => $q3->where('name', 'like', '%' . $search . '%'));
                    }
                });
            })
            ->latest()
            ->paginate($request->per_page ?? 10)
            ->withQueryString();

        // Inject user name into each leave request

      $leaveRequests->getCollection()->transform(function ($request) {
    if ($request->teacher) {
        $request->user_name = $request->teacher->full_name;
    } elseif ($request->student) {
        $request->user_name = $request->student->full_name;
    } else {
        $request->user_name = '-';
    }

    return $request;
});
        return Inertia::render('Leave/Request/Index', [
            'leaveRequests' => $leaveRequests,
            'filters' => $request->only(['user_type', 'status', 'leave_type_id', 'search', 'per_page']),
            'leaveTypes' => LeaveType::where('is_active', true)->get(['id', 'name', 'code', 'applies_to']),
            'staffList' => Staff::select('id', 'name', 'type')->get(),
            'studentList' => Student::select('id', 'name', 'student_code')->get(),
        ]);
    }

    public function create()
    {
        return Inertia::render('Leave/Request/Create', [
            'leaveTypes' => LeaveType::where('is_active', true)->get(['id', 'name', 'code', 'applies_to', 'days_per_year']),
            'staffList' => Staff::select('id', 'name', 'type')->get(),
            'studentList' => Student::select('id', 'name', 'student_code')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_type' => 'required|in:staff,student',
            'user_id' => 'required|integer',
            'leave_type_id' => 'required|exists:leave_types,id',
            'start_date_bs' => 'required|string',
            'end_date_bs' => 'required|string',
            'reason' => 'required|string|min:5|max:500',
            'is_half_day' => 'boolean',
            'half_day_period' => 'required_if:is_half_day,true|nullable|in:morning,afternoon',
        ]);

        // Validate user exists in correct table
        if ($validated['user_type'] === 'staff') {
            if (!Staff::find($validated['user_id'])) {
                return back()->withErrors(['user_id' => 'Selected staff member does not exist.']);
            }
        } else {
            if (!Student::find($validated['user_id'])) {
                return back()->withErrors(['user_id' => 'Selected student does not exist.']);
            }
        }

        // Validate leave type applies to this user type
        $leaveType = LeaveType::findOrFail($validated['leave_type_id']);
        if ($leaveType->applies_to !== 'both' && $leaveType->applies_to !== $validated['user_type']) {
            return back()->withErrors(['leave_type_id' => 'This leave type is not available for ' . $validated['user_type'] . '.']);
        }

        // Convert BS dates to AD
        $startAd = LaravelNepaliDate::from($validated['start_date_bs'])->toEnglishDate();
        $endAd = LaravelNepaliDate::from($validated['end_date_bs'])->toEnglishDate();

        if (strtotime($endAd) < strtotime($startAd)) {
            return back()->withErrors(['end_date_bs' => 'End date cannot be before start date.']);
        }

        // Calculate total days
        $start = new \DateTime($startAd);
        $end = new \DateTime($endAd);
        $totalDays = $start->diff($end)->days + 1;

        if ($validated['is_half_day'] && $totalDays > 1) {
            return back()->withErrors(['is_half_day' => 'Half day leave can only be for a single day.']);
        }

        if ($validated['is_half_day']) {
            $totalDays = 0.5;
        }

        // Check for overlapping approved/pending leaves
        $overlap = LeaveRequest::where('user_type', $validated['user_type'])
            ->where('user_id', $validated['user_id'])
            ->whereNotIn('status', ['cancelled', 'rejected'])
            ->where(function ($q) use ($startAd, $endAd) {
                $q->whereBetween('start_date', [$startAd, $endAd])
                    ->orWhereBetween('end_date', [$startAd, $endAd])
                    ->orWhere(function ($q2) use ($startAd, $endAd) {
                        $q2->where('start_date', '<=', $startAd)
                            ->where('end_date', '>=', $endAd);
                    });
            })
            ->exists();

        if ($overlap) {
            return back()->withErrors(['start_date_bs' => 'Leave already exists for these dates.']);
        }

        LeaveRequest::create([
            'user_type' => $validated['user_type'],
            'user_id' => $validated['user_id'],
            'leave_type_id' => $validated['leave_type_id'],
            'start_date' => $startAd,
            'start_date_bs' => $validated['start_date_bs'],
            'end_date' => $endAd,
            'end_date_bs' => $validated['end_date_bs'],
            'total_days' => $totalDays,
            'reason' => $validated['reason'],
            'is_half_day' => $validated['is_half_day'] ?? false,
            'half_day_period' => $validated['half_day_period'] ?? null,
            'status' => 'pending',
        ]);

        return redirect()->route('leave-requests.index')->with('success', 'Leave request submitted successfully.');
    }

   public function show(LeaveRequest $leaveRequest)
{
    $leaveRequest->load([
        'leaveType',
        'reviewer',
        'staff',
        'student',
    ]);

    $leaveRequest->user_name =
        $leaveRequest->staff?->full_name ??
        $leaveRequest->student?->full_name ??
        '-';

    return Inertia::render('Leave/Request/Show', [
        'leaveRequest' => $leaveRequest,
    ]);
}

    public function approve(LeaveRequest $leaveRequest)
    {
        if ($leaveRequest->status !== 'pending') {
            return back()->with('error', 'Only pending requests can be approved.');
        }

        DB::transaction(function () use ($leaveRequest) {
            $leaveRequest->update([
                'status' => 'approved',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);
        });

        return back()->with('success', 'Leave request approved.');
    }

    public function reject(Request $request, LeaveRequest $leaveRequest)
    {
        if ($leaveRequest->status !== 'pending') {
            return back()->with('error', 'Only pending requests can be rejected.');
        }

        $validated = $request->validate([
            'reviewer_remarks' => 'required|string|min:5|max:500',
        ]);

        DB::transaction(function () use ($leaveRequest, $validated) {
            $leaveRequest->update([
                'status' => 'rejected',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'reviewer_remarks' => $validated['reviewer_remarks'],
            ]);
        });

        return back()->with('success', 'Leave request rejected.');
    }

    public function cancel(LeaveRequest $leaveRequest)
    {
        if (!in_array($leaveRequest->status, ['pending', 'approved'])) {
            return back()->with('error', 'Only pending or approved requests can be cancelled.');
        }

        DB::transaction(function () use ($leaveRequest) {
            $leaveRequest->update([
                'status' => 'cancelled',
            ]);
        });

        return back()->with('success', 'Leave request cancelled.');
    }
}
