<?php

namespace App\Http\Controllers\Attendance;

use Anuzpandey\LaravelNepaliDate\LaravelNepaliDate;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\Section;
use App\Models\StudentAttendance;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class StudentAttendanceController extends Controller
{
    public function index(Request $request, AttendanceService $service)
    {
        $hasFilters = $request->filled('academic_year_id')
            && $request->filled('grade_id')
            && $request->filled('section_id')
            && $request->filled('attendance_date_bs');

        $validation = ['allowed' => true, 'message' => null, 'holiday' => null];
        $academicRecords = collect();
        $existingAttendance = collect();
        $studentIdsWithLeave = collect();
        $pendingLeaves = collect();

        if ($hasFilters) {
            $request->validate([
                'academic_year_id' => 'required|exists:academic_years,id',
                'grade_id' => 'required|exists:grades,id',
                'section_id' => 'required|exists:sections,id',
                'attendance_date_bs' => 'required|string',
            ]);

            $dateBs = $request->attendance_date_bs;
            $dateAd = LaravelNepaliDate::from($dateBs)->toEnglishDate();
            $date = Carbon::parse($dateAd);

            $validation = $service->validateDate($date, $request->academic_year_id);

            if ($validation['allowed']) {
                $academicRecords = $service->getStudentsForClass(
                    $request->academic_year_id,
                    $request->grade_id,
                    $request->section_id
                );

                $studentIds = $academicRecords->pluck('student.id');

                $existingAttendance = StudentAttendance::forClass(
                    $request->academic_year_id,
                    $request->grade_id,
                    $request->section_id
                )->forDate($date)->get()->keyBy('student_id');

                $approvedLeaves = $service->getApprovedLeavesForStudents($studentIds, $date);
                $studentIdsWithLeave = $approvedLeaves->pluck('user_id');

                $rawPendingLeaves = $service->getPendingLeavesForStudents($studentIds, $date);
                $studentMap = $academicRecords->pluck('student')->filter()->keyBy('id');
                $pendingLeaves = $rawPendingLeaves->map(fn ($leave) => [
                    'id' => $leave->id,
                    'student_name' => $studentMap->get($leave->user_id)?->name ?? 'Unknown',
                    'leave_type' => $leave->leaveType?->name ?? 'N/A',
                    'start_date_bs' => $leave->start_date_bs,
                    'end_date_bs' => $leave->end_date_bs,
                    'total_days' => $leave->total_days,
                    'reason' => $leave->reason,
                ]);
            }
        }

        $studentData = $academicRecords->map(function ($record) use ($existingAttendance, $studentIdsWithLeave) {
            $student = $record->student;
            $attendance = $existingAttendance->get($student->id);

            return [
                'id' => $student->id,
                'name' => $student->name,
                'student_code' => $student->student_code,
                'roll_no' => $record->roll_no,
                'status' => $attendance?->status ?? null,
                'remarks' => $attendance?->remarks ?? null,
                'is_leave' => $studentIdsWithLeave->contains($student->id),
            ];
        });

        $activeYear = AcademicYear::where('is_active', true)->first();

        return Inertia::render('Attendance/Student/Index', [
            'students' => $studentData,
            'filters' => $request->only(['academic_year_id', 'grade_id', 'section_id', 'attendance_date_bs']),
            'academicYears' => AcademicYear::all(['id', 'name', 'is_active']),
            'grades' => Grade::with('academicYears:id,name', 'sections:id,name')->get(['id', 'name']),
            'activeAcademicYearId' => $activeYear?->id,
            'dateValidation' => $validation,
            'pendingLeaves' => $pendingLeaves,
        ]);
    }

    public function store(Request $request, AttendanceService $service)
    {
        $validated = $request->validate([
            'attendance_date_bs' => 'required|string',
            'academic_year_id' => 'required|exists:academic_years,id',
            'grade_id' => 'required|exists:grades,id',
            'section_id' => 'required|exists:sections,id',
            'records' => 'required|array|min:1',
            'records.*.student_id' => 'required|exists:students,id',
            'records.*.status' => 'required|in:P,A,L,HD,LV',
            'records.*.remarks' => 'nullable|string|max:255',
        ]);

        $dateAd = LaravelNepaliDate::from($validated['attendance_date_bs'])->toEnglishDate();
        $date = Carbon::parse($dateAd);

        $validation = $service->validateDate($date, $validated['academic_year_id']);
        if (!$validation['allowed']) {
            return back()->withErrors(['attendance_date_bs' => $validation['message']]);
        }

        $records = collect($validated['records'])->map(function ($record) use ($validated) {
            return [
                'student_id' => $record['student_id'],
                'academic_year_id' => $validated['academic_year_id'],
                'grade_id' => $validated['grade_id'],
                'section_id' => $validated['section_id'],
                'status' => $record['status'],
                'remarks' => $record['remarks'] ?? null,
            ];
        })->toArray();

        $count = $service->storeStudentAttendance($records, $date, $validated['attendance_date_bs'], $request->user()->id); 
        return back()->with('success', "Attendance saved for {$count} students.");
    }
}
