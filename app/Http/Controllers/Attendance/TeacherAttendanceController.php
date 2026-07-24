<?php

namespace App\Http\Controllers\Attendance;

use Anuzpandey\LaravelNepaliDate\LaravelNepaliDate;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\TeacherAttendance;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TeacherAttendanceController extends Controller
{
    private function getActiveAcademicYearId(): int
    {
        $year = AcademicYear::where('is_active', true)->first();
        return $year?->id ?? 1;
    }

    public function index(Request $request, AttendanceService $service)
    {
        $hasDate = $request->filled('attendance_date_bs');

        $validation = ['allowed' => true, 'message' => null, 'holiday' => null];
        $teachers = collect();
        $existingAttendance = collect();
        $staffIdsWithLeave = collect();
        $pendingLeaves = collect();

        if ($hasDate) {
            $request->validate([
                'attendance_date_bs' => 'required|string',
            ]);

            $dateBs = $request->attendance_date_bs;
            $dateAd = LaravelNepaliDate::from($dateBs)->toEnglishDate();
            $date = Carbon::parse($dateAd);

            $validation = $service->validateDate($date, $this->getActiveAcademicYearId());

            if ($validation['allowed']) {
                $teachers = $service->getActiveTeachers();

                $staffIds = $teachers->pluck('id');

                $existingAttendance = TeacherAttendance::forDate($date)->get()->keyBy('staff_id');

                $approvedLeaves = $service->getApprovedLeavesForTeachers($staffIds, $date);
                $staffIdsWithLeave = $approvedLeaves->pluck('user_id');

                $rawPendingLeaves = $service->getPendingLeavesForTeachers($staffIds, $date);
                $teacherMap = $teachers->keyBy('id');
                $pendingLeaves = $rawPendingLeaves->map(fn ($leave) => [
                    'id' => $leave->id,
                    'teacher_name' => $teacherMap->get($leave->user_id)?->name ?? 'Unknown',
                    'leave_type' => $leave->leaveType?->name ?? 'N/A',
                    'start_date_bs' => $leave->start_date_bs,
                    'end_date_bs' => $leave->end_date_bs,
                    'total_days' => $leave->total_days,
                    'reason' => $leave->reason,
                ]);
            }
        }

        $teacherData = $teachers->map(function ($teacher) use ($existingAttendance, $staffIdsWithLeave) {
            $attendance = $existingAttendance->get($teacher->id);

            return [
                'id' => $teacher->id,
                'name' => $teacher->name,
                'employee_code' => $teacher->employee_code,
                'position' => $teacher->position,
                'status' => $attendance?->status ?? null,
                'remarks' => $attendance?->remarks ?? null,
                'is_leave' => $staffIdsWithLeave->contains($teacher->id),
            ];
        });

        return Inertia::render('Attendance/Teacher/Index', [
            'teachers' => $teacherData,
            'filters' => $request->only(['attendance_date_bs']),
            'dateValidation' => $validation,
            'pendingLeaves' => $pendingLeaves,
        ]);
    }

    public function store(Request $request, AttendanceService $service)
    {
        $validated = $request->validate([
            'attendance_date_bs' => 'required|string',
            'records' => 'required|array|min:1',
            'records.*.staff_id' => 'required|exists:staff,id',
            'records.*.status' => 'required|in:P,A,L,HD,LV',
            'records.*.remarks' => 'nullable|string|max:255',
        ]);

        $dateAd = LaravelNepaliDate::from($validated['attendance_date_bs'])->toEnglishDate();
        $date = Carbon::parse($dateAd);

        $validation = $service->validateDate($date, $this->getActiveAcademicYearId());
        if (!$validation['allowed']) {
            return back()->withErrors(['attendance_date_bs' => $validation['message']]);
        }

        $records = collect($validated['records'])->map(function ($record) {
            return [
                'staff_id' => $record['staff_id'],
                'status' => $record['status'],
                'remarks' => $record['remarks'] ?? null,
            ];
        })->toArray();

        $count = $service->storeTeacherAttendance($records, $date, $validated['attendance_date_bs'], $request->user()->id);

        return back()->with('success', "Attendance saved for {$count} teachers.");
    }
}
