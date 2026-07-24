<?php

namespace Tests\Feature\Dashboard;

use App\Models\AcademicYear;
use App\Models\Billing\Collection;
use App\Models\Exam\ExamSchedule;
use App\Models\Exam\ExamType;
use App\Models\Fee\FeeDueItem;
use App\Models\Fee\FeeType;
use App\Models\Grade;
use App\Models\Holidays;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Section;
use App\Models\Staff\Staff;
use App\Models\Student;
use App\Models\StudentAcademicRecord;
use App\Models\StudentAttendance;
use App\Models\TeacherAttendance;
use App\Models\Transportation\TransportRoute;
use App\Models\Transportation\TransportStation;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private AcademicYear $activeYear;
    private Student $student1;
    private Student $student2;
    private Collection $collection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activeYear = AcademicYear::factory()->create([
            'is_active' => true,
            'name' => '2082/083',
            'start_date' => '2025-04-13',
            'end_date' => '2026-04-12',
        ]);

        $feeType = FeeType::create([
            'name' => 'Monthly Fee',
            'code' => 'MONTHLY',
            'frequency' => 'monthly',
            'is_active' => true,
        ]);

        $grade = Grade::create(['name' => 'Class 1', 'code' => '1']);
        $section = Section::create(['name' => 'A']);

        $this->student1 = Student::create([
            'name' => 'Ram Sharma',
            'student_code' => 'SCH-2026-001',
            'registration_no' => 'REG-2026-0001',
            'gender' => 'male',
            'date_of_birth' => '2010-01-01',
        ]);
        $this->student2 = Student::create([
            'name' => 'Sita Poudel',
            'student_code' => 'SCH-2026-002',
            'registration_no' => 'REG-2026-0002',
            'gender' => 'female',
            'date_of_birth' => '2010-02-02',
        ]);

        foreach ([$this->student1, $this->student2] as $s) {
            StudentAcademicRecord::create([
                'student_id' => $s->id,
                'academic_year_id' => $this->activeYear->id,
                'grade_id' => $grade->id,
                'section_id' => $section->id,
                'status' => 'active',
            ]);

            FeeDueItem::create([
                'student_id' => $s->id,
                'fee_type_id' => $feeType->id,
                'academic_year_id' => $this->activeYear->id,
                'billing_year' => 2082,
                'billing_month' => 1,
                'amount' => 1000.00,
                'paid_amount' => 500.00,
                'status' => 'partial',
            ]);

            FeeDueItem::create([
                'student_id' => $s->id,
                'fee_type_id' => $feeType->id,
                'academic_year_id' => $this->activeYear->id,
                'billing_year' => 2082,
                'billing_month' => 2,
                'amount' => 1000.00,
                'paid_amount' => 1000.00,
                'status' => 'paid',
            ]);
        }

        Staff::factory()->count(3)->create(['type' => 'teaching', 'status' => 'active']);
        Staff::factory()->count(2)->create(['type' => 'non_teaching', 'status' => 'active']);

        $vehicle = Vehicle::create(['vehicle_number' => 'BA 1 JA 1234', 'vehicle_type' => 'bus', 'seat_capacity' => 40, 'status' => 'active']);
        $route = TransportRoute::create([
            'name' => 'Route A', 'start_point' => 'X', 'end_point' => 'Y',
            'vehicle_id' => $vehicle->id, 'status' => 'active',
        ]);
        TransportStation::create([
            'name' => 'Station 1', 'route_id' => $route->id,
            'academic_year_id' => $this->activeYear->id, 'status' => 'active',
        ]);

        $examType = ExamType::create(['name' => 'Terminal', 'code' => 'TERM', 'sort_order' => 1, 'is_active' => true]);

        $sysUser = User::factory()->create();

        ExamSchedule::create([
            'exam_type_id' => $examType->id,
            'grade_id' => $grade->id,
            'academic_year_id' => $this->activeYear->id,
            'name' => 'Term Exam 2082',
            'start_date' => now(),
            'end_date' => now()->addDays(5),
            'is_published' => true,
            'created_by' => $sysUser->id,
        ]);

        Holidays::create([
            'title' => 'Dashain',
            'holiday_type' => 'public',
            'from_date' => now(),
            'to_date' => now()->addDay(),
            'from_date_bs' => '2082-04-01',
            'to_date_bs' => '2082-04-02',
            'total_days' => 1,
            'academic_year_id' => $this->activeYear->id,
            'created_by' => $sysUser->id,
        ]);

        $leaveType = LeaveType::create([
            'name' => 'Sick Leave', 'code' => 'SICK',
            'applies_to' => 'staff', 'is_active' => true,
        ]);

        LeaveRequest::create([
            'user_type' => 'staff',
            'user_id' => $sysUser->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => now(),
            'start_date_bs' => '2082-01-01',
            'end_date' => now(),
            'end_date_bs' => '2082-01-01',
            'total_days' => 1,
            'reason' => 'Sick',
            'status' => 'pending',
        ]);

        $this->collection = Collection::create([
            'student_id' => $this->student1->id,
            'academic_year_id' => $this->activeYear->id,
            'receipt_no' => 'RCP-2026-0001',
            'total_paid' => 1500.00,
            'payment_date_ad' => now(),
            'payment_date_bs' => '2082-04-15',
            'payment_method' => 'cash',
            'collected_by' => $sysUser->id,
        ]);

        $today = now()->format('Y-m-d');
        StudentAttendance::create([
            'student_id' => $this->student1->id,
            'academic_year_id' => $this->activeYear->id,
            'grade_id' => $grade->id,
            'section_id' => $section->id,
            'attendance_date' => $today,
            'attendance_date_bs' => '2082-04-15',
            'status' => 'P',
            'recorded_by' => $sysUser->id,
        ]);
        StudentAttendance::create([
            'student_id' => $this->student2->id,
            'academic_year_id' => $this->activeYear->id,
            'grade_id' => $grade->id,
            'section_id' => $section->id,
            'attendance_date' => $today,
            'attendance_date_bs' => '2082-04-15',
            'status' => 'A',
            'recorded_by' => $sysUser->id,
        ]);

        $existingStaff = Staff::teaching()->first();
        TeacherAttendance::create([
            'staff_id' => $existingStaff->id,
            'attendance_date' => $today,
            'attendance_date_bs' => '2082-04-15',
            'status' => 'P',
            'recorded_by' => $sysUser->id,
        ]);
    }

    public function test_dashboard_requires_authentication(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_dashboard_renders_with_all_stats(): void
    {
        $this->authUser([]);
        $response = $this->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Dashboard/Index')
            ->has('stats', fn ($stats) => $stats
                ->where('totalStudents', 2)
                ->where('activeStudents', 2)
                ->where('totalStaff', 5)
                ->where('teachingStaff', 3)
                ->where('nonTeachingStaff', 2)
                ->where('totalCollection', 1500)
                ->where('totalOutstanding', 1000)
                ->whereType('monthlyCollectionTrend', 'array')
                ->whereType('gradeDistribution', 'array')
                ->whereType('paymentMethodDistribution', 'array')
                ->whereType('recentTransactions', 'array')
                ->whereType('upcomingEvents', 'array')
                ->where('transportRoutes', 1)
                ->where('transportStations', 1)
                ->where('vehicles', 1)
                ->where('examSchedules', 1)
                ->where('pendingLeaves', 1)
                ->where('holidays', 1)
                ->has('studentAttendance', fn ($att) => $att
                    ->where('total', 2)
                    ->where('present', 1)
                    ->where('absent', 1)
                    ->where('late', 0)
                    ->where('leave', 0)
                    ->where('marked', 2)
                    ->where('percentage', 50)
                )
                ->has('staffAttendance', fn ($att) => $att
                    ->where('total', 5)
                    ->where('present', 1)
                    ->where('absent', 0)
                    ->where('late', 0)
                    ->where('leave', 0)
                    ->where('marked', 1)
                    ->where('percentage', 20)
                )
            )
        );
    }

    public function test_dashboard_returns_consistent_outstanding(): void
    {
        $this->authUser([]);
        $response = $this->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->where('stats.totalOutstanding', 1000)
        );
    }

    public function test_dashboard_returns_recent_transactions(): void
    {
        $this->authUser([]);
        $response = $this->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->has('stats.recentTransactions', 1)
            ->where('stats.recentTransactions.0.receipt_no', $this->collection->receipt_no)
            ->where('stats.recentTransactions.0.student_name', 'Ram Sharma')
            ->where('stats.recentTransactions.0.amount', 1500)
        );
    }

    public function test_dashboard_handles_no_active_year(): void
    {
        $this->activeYear->update(['is_active' => false]);

        $this->authUser([]);
        $response = $this->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->where('stats.activeStudents', 0)
            ->where('stats.examSchedules', 0)
            ->where('stats.holidays', 0)
        );
    }

    public function test_dashboard_handles_empty_data_types(): void
    {
        $this->authUser([]);
        $response = $this->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->has('stats.monthlyCollectionTrend')
            ->has('stats.gradeDistribution')
            ->has('stats.paymentMethodDistribution')
            ->has('stats.upcomingEvents')
        );
    }
}
