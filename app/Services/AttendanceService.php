<?php

namespace App\Services;

use App\Models\Holidays;
use App\Models\LeaveRequest;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentAcademicRecord;
use App\Models\TeacherAttendance;
use App\Models\Staff\Staff;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    public function isWeekend(Carbon $date): bool
    {
        return in_array($date->dayOfWeek, [Carbon::SATURDAY, Carbon::SUNDAY]);
    }

    public function getHolidayForDate(Carbon $date, int $academicYearId): ?Holidays
    {
        return Holidays::where('academic_year_id', $academicYearId)
            ->where('from_date', '<=', $date)
            ->where('to_date', '>=', $date)
            ->first();
    }

    public function validateDate(Carbon $date, int $academicYearId): array
    {
        if ($this->isWeekend($date)) {
            return [
                'allowed' => false,
                'message' => $date->format('l') . ' is a weekend. Attendance cannot be marked.',
                'holiday' => null,
            ];
        }

        $holiday = $this->getHolidayForDate($date, $academicYearId);
        if ($holiday) {
            return [
                'allowed' => false,
                'message' => '"' . $holiday->title . '" is a holiday (' . $holiday->from_date_bs . ' to ' . $holiday->to_date_bs . '). Attendance cannot be marked.',
                'holiday' => $holiday,
            ];
        }

        return [
            'allowed' => true,
            'message' => null,
            'holiday' => null,
        ];
    }

    public function getStudentsForClass(int $academicYearId, int $gradeId, int $sectionId): Collection
    {
        return StudentAcademicRecord::where('academic_year_id', $academicYearId)
            ->where('grade_id', $gradeId)
            ->where('section_id', $sectionId)
            ->where('status', 'active')
            ->with('student')
            ->orderBy('roll_no')
            ->get()
            ->filter(fn ($record) => $record->student)
            ->values();
    }

    public function getActiveTeachers(): Collection
    {
        return Staff::where('type', 'teaching')
            ->where('status', 'active')
            ->orderBy('name')
            ->get();
    }

    public function getApprovedLeavesForStudents(Collection $studentIds, Carbon $date): Collection
    {
        if ($studentIds->isEmpty()) {
            return collect();
        }

        return LeaveRequest::where('user_type', 'student')
            ->whereIn('user_id', $studentIds)
            ->where('status', 'approved')
            ->where('start_date', '<=', $date)
            ->where('end_date', '>=', $date)
            ->get();
    }

    public function getApprovedLeavesForTeachers(Collection $staffIds, Carbon $date): Collection
    {
        if ($staffIds->isEmpty()) {
            return collect();
        }

        return LeaveRequest::where('user_type', 'staff')
            ->whereIn('user_id', $staffIds)
            ->where('status', 'approved')
            ->where('start_date', '<=', $date)
            ->where('end_date', '>=', $date)
            ->get();
    }

    public function getPendingLeavesForStudents(Collection $studentIds, Carbon $date): Collection
    {
        if ($studentIds->isEmpty()) {
            return collect();
        }

        return LeaveRequest::where('user_type', 'student')
            ->whereIn('user_id', $studentIds)
            ->where('status', 'pending')
            ->where('start_date', '<=', $date)
            ->where('end_date', '>=', $date)
            ->with('leaveType')
            ->get();
    }

    public function getPendingLeavesForTeachers(Collection $staffIds, Carbon $date): Collection
    {
        if ($staffIds->isEmpty()) {
            return collect();
        }

        return LeaveRequest::where('user_type', 'staff')
            ->whereIn('user_id', $staffIds)
            ->where('status', 'pending')
            ->where('start_date', '<=', $date)
            ->where('end_date', '>=', $date)
            ->with('leaveType')
            ->get();
    }

    public function storeStudentAttendance(array $records, Carbon $date, string $dateBs, int $userId): int
    {
        $count = 0;

        DB::transaction(function () use ($records, $date, $dateBs, $userId, &$count) {
            foreach ($records as $record) {
                $existing = StudentAttendance::where('student_id', $record['student_id'])
                    ->where('attendance_date', $date)
                    ->first();

                if ($existing) {
                    $existing->update([
                        'academic_year_id' => $record['academic_year_id'],
                        'grade_id' => $record['grade_id'],
                        'section_id' => $record['section_id'],
                        'status' => $record['status'],
                        'remarks' => $record['remarks'] ?? null,
                        'attendance_date_bs' => $dateBs,
                        'updated_by' => $userId,
                    ]);
                } else {
                    StudentAttendance::create([
                        'academic_year_id' => $record['academic_year_id'],
                        'grade_id' => $record['grade_id'],
                        'section_id' => $record['section_id'],
                        'student_id' => $record['student_id'],
                        'attendance_date' => $date,
                        'attendance_date_bs' => $dateBs,
                        'status' => $record['status'],
                        'remarks' => $record['remarks'] ?? null,
                        'recorded_by' => $userId,
                    ]);
                }

                $count++;
            }
        });

        return $count;
    }

    public function storeTeacherAttendance(array $records, Carbon $date, string $dateBs, int $userId): int
    {
        $count = 0;

        DB::transaction(function () use ($records, $date, $dateBs, $userId, &$count) {
            foreach ($records as $record) {
                $existing = TeacherAttendance::where('staff_id', $record['staff_id'])
                    ->where('attendance_date', $date)
                    ->first();

                if ($existing) {
                    $existing->update([
                        'status' => $record['status'],
                        'remarks' => $record['remarks'] ?? null,
                        'attendance_date_bs' => $dateBs,
                        'updated_by' => $userId,
                    ]);
                } else {
                    TeacherAttendance::create([
                        'staff_id' => $record['staff_id'],
                        'attendance_date' => $date,
                        'attendance_date_bs' => $dateBs,
                        'status' => $record['status'],
                        'remarks' => $record['remarks'] ?? null,
                        'recorded_by' => $userId,
                    ]);
                }

                $count++;
            }
        });

        return $count;
    }
}
