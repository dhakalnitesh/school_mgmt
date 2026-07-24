<?php

namespace App\Services\Dashboard;

use App\Models\AcademicYear;
use App\Models\Billing\Collection;
use App\Models\Exam\ExamSchedule;
use App\Models\Fee\FeeDueItem;
use App\Models\Holidays;
use App\Models\LeaveRequest;
use App\Models\Staff\Staff;
use App\Models\Student;
use App\Models\StudentAcademicRecord;
use App\Models\StudentAttendance;
use App\Models\TeacherAttendance;
use App\Models\Transportation\TransportRoute;
use App\Models\Transportation\TransportStation;
use App\Models\Vehicle;

class DashboardService
{
    public function getActiveYear(): ?AcademicYear
    {
        return AcademicYear::where('is_active', true)->first();
    }

    public function getStudentCounts(?AcademicYear $activeYear): array
    {
        $totalStudents = Student::count();
        $activeStudents = $activeYear
            ? StudentAcademicRecord::where('academic_year_id', $activeYear->id)
                ->where('status', 'active')
                ->distinct('student_id')
                ->count('student_id')
            : 0;

        return [
            'total_students' => $totalStudents,
            'active_students' => $activeStudents,
        ];
    }

    public function getStaffCounts(): array
    {
        return [
            'total_staff' => Staff::count(),
            'teaching' => Staff::teaching()->count(),
            'non_teaching' => Staff::nonTeaching()->count(),
        ];
    }

    public function getFinancialSummary(): array
    {
        $totalCollection = Collection::whereNull('cancelled_at')
            ->sum('total_paid');

        $totalOutstanding = round(
            FeeDueItem::whereIn('status', ['pending', 'partial'])
                ->selectRaw('COALESCE(SUM(amount - paid_amount - discount_amount), 0) as total')
                ->value('total'),
            2
        );

        return [
            'total_collection' => round($totalCollection, 2),
            'total_outstanding' => $totalOutstanding,
        ];
    }

    public function getMonthlyCollectionTrend(): array
    {
        return Collection::whereNull('cancelled_at')
            ->whereNotNull('payment_date_bs')
            ->selectRaw("
                SUBSTRING(payment_date_bs, 1, 4) as year,
                CAST(SUBSTRING(payment_date_bs, 6, 2) AS UNSIGNED) as month,
                SUM(total_paid) as total
            ")
            ->groupBy('year', 'month')
            ->orderBy('year')
            ->orderBy('month')
            ->get()
            ->map(fn ($row) => [
                'year' => (int) $row->year,
                'month' => (int) $row->month,
                'total' => (float) $row->total,
            ])
            ->toArray();
    }

    public function getGradeDistribution(?AcademicYear $activeYear): array
    {
        if (!$activeYear) return [];

        return StudentAcademicRecord::where('academic_year_id', $activeYear->id)
            ->where('status', 'active')
            ->selectRaw('grade_id, COUNT(*) as count')
            ->groupBy('grade_id')
            ->with('grade:id,name')
            ->get()
            ->map(fn ($record) => [
                'grade_name' => $record->grade?->name ?? 'Unknown',
                'count' => (int) $record->count,
            ])
            ->toArray();
    }

    public function getPaymentMethodDistribution(): array
    {
        return Collection::whereNull('cancelled_at')
            ->selectRaw('payment_method, SUM(total_paid) as total')
            ->groupBy('payment_method')
            ->get()
            ->map(fn ($row) => [
                'method' => $row->payment_method,
                'total' => (float) $row->total,
            ])
            ->toArray();
    }

    public function getRecentTransactions(int $limit = 5): array
    {
        return Collection::whereNull('cancelled_at')
            ->with('student:id,name')
            ->latest()
            ->take($limit)
            ->get()
            ->map(fn ($c) => [
                'receipt_no' => $c->receipt_no,
                'student_name' => $c->student?->name ?? 'N/A',
                'amount' => (float) $c->total_paid,
                'payment_method' => $c->payment_method,
                'payment_date_bs' => $c->payment_date_bs,
            ])
            ->toArray();
    }

    public function getStudentAttendanceSummary(?AcademicYear $activeYear): array
    {
        $today = now();

        $totalActive = $activeYear
            ? StudentAcademicRecord::where('academic_year_id', $activeYear->id)
                ->where('status', 'active')
                ->count()
            : 0;

        $present = StudentAttendance::whereDate('attendance_date', $today)
            ->where('status', 'P')->count();
        $absent = StudentAttendance::whereDate('attendance_date', $today)
            ->where('status', 'A')->count();
        $late = StudentAttendance::whereDate('attendance_date', $today)
            ->where('status', 'L')->count();
        $leave = StudentAttendance::whereDate('attendance_date', $today)
            ->where('status', 'LV')->count();
        $marked = $present + $absent + $late + $leave;

        return [
            'total' => $totalActive,
            'present' => $present,
            'absent' => $absent,
            'late' => $late,
            'leave' => $leave,
            'marked' => $marked,
            'percentage' => $totalActive > 0 ? round(($present / $totalActive) * 100, 1) : 0,
        ];
    }

    public function getStaffAttendanceSummary(): array
    {
        $today = now();
        $totalStaff = Staff::where('status', 'active')->count();

        $present = TeacherAttendance::whereDate('attendance_date', $today)
            ->where('status', 'P')->count();
        $absent = TeacherAttendance::whereDate('attendance_date', $today)
            ->where('status', 'A')->count();
        $late = TeacherAttendance::whereDate('attendance_date', $today)
            ->where('status', 'L')->count();
        $leave = TeacherAttendance::whereDate('attendance_date', $today)
            ->where('status', 'LV')->count();
        $marked = $present + $absent + $late + $leave;

        return [
            'total' => $totalStaff,
            'present' => $present,
            'absent' => $absent,
            'late' => $late,
            'leave' => $leave,
            'marked' => $marked,
            'percentage' => $totalStaff > 0 ? round(($present / $totalStaff) * 100, 1) : 0,
        ];
    }

    public function getUpcomingEvents(?AcademicYear $activeYear, int $limit = 5): array
    {
        if (!$activeYear) return [];

        return Holidays::where('academic_year_id', $activeYear->id)
            ->where('from_date', '>=', now())
            ->orderBy('from_date')
            ->take($limit)
            ->get()
            ->map(fn ($h) => [
                'title' => $h->title,
                'type' => $h->holiday_type,
                'date' => $h->from_date_bs ?? optional($h->from_date)->format('Y-m-d'),
            ])
            ->toArray();
    }

    public function getTransportCounts(): array
    {
        return [
            'vehicles' => Vehicle::count(),
            'routes' => TransportRoute::count(),
            'stations' => TransportStation::count(),
        ];
    }

    public function getExamScheduleCount(?AcademicYear $activeYear): int
    {
        if (!$activeYear) return 0;
        return ExamSchedule::where('academic_year_id', $activeYear->id)->count();
    }

    public function getPendingLeaveCount(): int
    {
        return LeaveRequest::where('status', 'pending')->count();
    }

    public function getHolidayCount(?AcademicYear $activeYear): int
    {
        if (!$activeYear) return 0;
        return Holidays::where('academic_year_id', $activeYear->id)->count();
    }

    public function getAll(?AcademicYear $activeYear = null): array
    {
        $activeYear ??= $this->getActiveYear();
        $students = $this->getStudentCounts($activeYear);
        $staff = $this->getStaffCounts();
        $financial = $this->getFinancialSummary();
        $transport = $this->getTransportCounts();
        $studentAttendance = $this->getStudentAttendanceSummary($activeYear);
        $staffAttendance = $this->getStaffAttendanceSummary();

        return [
            'totalStudents' => $students['total_students'],
            'activeStudents' => $students['active_students'],
            'totalStaff' => $staff['total_staff'],
            'teachingStaff' => $staff['teaching'],
            'nonTeachingStaff' => $staff['non_teaching'],
            'totalCollection' => $financial['total_collection'],
            'totalOutstanding' => $financial['total_outstanding'],
            'vehicles' => $transport['vehicles'],
            'transportRoutes' => $transport['routes'],
            'transportStations' => $transport['stations'],
            'examSchedules' => $this->getExamScheduleCount($activeYear),
            'pendingLeaves' => $this->getPendingLeaveCount(),
            'holidays' => $this->getHolidayCount($activeYear),
            'monthlyCollectionTrend' => $this->getMonthlyCollectionTrend(),
            'gradeDistribution' => $this->getGradeDistribution($activeYear),
            'paymentMethodDistribution' => $this->getPaymentMethodDistribution(),
            'recentTransactions' => $this->getRecentTransactions(),
            'upcomingEvents' => $this->getUpcomingEvents($activeYear),
            'studentAttendance' => $studentAttendance,
            'staffAttendance' => $staffAttendance,
        ];
    }
}
