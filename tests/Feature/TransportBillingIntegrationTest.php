<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Fee\FeeAssignment;
use App\Models\Fee\FeeDueItem;
use App\Models\Fee\FeePlan;
use App\Models\Fee\FeeService;
use App\Models\Fee\FeeStructure;
use App\Models\Fee\FeeType;
use App\Models\Grade;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAcademicRecord;
use App\Models\Transportation\TransportRoute;
use App\Models\Transportation\TransportStation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransportBillingIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private AcademicYear $year;
    private Grade $grade;
    private Section $section;

    protected function setUp(): void
    {
        parent::setUp();

        $this->year = AcademicYear::factory()->create([
            'start_miti' => '2082-01',
            'end_miti' => '2082-12',
            'is_active' => true,
        ]);

        $this->grade = Grade::create(['name' => 'Class 1', 'code' => 'GRADE_1']);
        $this->section = Section::create(['name' => 'A']);
    }

    private function createTransportPrerequisites(): array
    {
        $transportService = FeeService::create([
            'name' => 'Transport Service',
            'code' => 'TRANSPORT',
            'category' => 'transport',
            'is_active' => true,
        ]);

        $transportPlan = FeePlan::create([
            'fee_service_id' => $transportService->id,
            'academic_year_id' => $this->year->id,
            'name' => 'Station A Plan',
            'amount' => 1700,
            'billing_frequency' => 'monthly',
            'effective_from_bs' => '2082-01',
            'is_active' => true,
        ]);

        $route = TransportRoute::create([
            'name' => 'Route 1',
            'start_point' => 'A',
            'end_point' => 'B',
            'status' => true,
        ]);

        $station = TransportStation::create([
            'name' => 'Station A',
            'route_id' => $route->id,
            'academic_year_id' => $this->year->id,
            'fee_plan_id' => $transportPlan->id,
            'fee' => 1700,
            'pickup_time' => '07:00',
            'drop_time' => '15:00',
            'status' => 'active',
        ]);

        return [
            'service' => $transportService,
            'plan' => $transportPlan,
            'route' => $route,
            'station' => $station,
        ];
    }

    private function createMandatoryFeeStructures(): void
    {
        $monthlyType = FeeType::create([
            'name' => 'Monthly Fee',
            'code' => 'MONTHLY',
            'frequency' => 'monthly',
            'is_active' => true,
        ]);

        FeeStructure::create([
            'fee_type_id' => $monthlyType->id,
            'grade_id' => $this->grade->id,
            'academic_year_id' => $this->year->id,
            'amount' => 2000,
        ]);
    }

    public function test_admission_with_transport_creates_fee_due_items(): void
    {
        $this->authUser(['create-student']);
        $this->createMandatoryFeeStructures();
        $transport = $this->createTransportPrerequisites();

        // No FeeType with code TRANSPORT exists yet — this is the bug scenario
        $this->assertDatabaseMissing('fee_types', ['code' => 'TRANSPORT']);

        // Admit a student with transport
        $response = $this->post(route('students.store'), [
            'name' => 'Test Student',
            'username' => 'teststudent',
            'email' => 'teststudent@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'academic_year_id' => $this->year->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
            'has_transport' => true,
            'route_id' => $transport['route']->id,
            'station_id' => $transport['station']->id,
            'effective_from_bs' => '2082-01',
            'gender' => 'male',
            'date_of_birth' => '2010-01-01',
        ]);

        $response->assertSessionHas('success');

        // Fetch the created student (Student has no email, it's on the User)
        $user = User::where('email', 'teststudent@example.com')->first();
        $this->assertNotNull($user);
        $student = Student::where('user_id', $user->id)->first();
        $this->assertNotNull($student);

        // Verify FeeType TRANSPORT was auto-created by firstOrCreate
        $this->assertDatabaseHas('fee_types', ['code' => 'TRANSPORT']);

        // Verify FeeDueItems exist for transport
        $transportFeeType = FeeType::where('code', 'TRANSPORT')->first();
        $this->assertNotNull($transportFeeType);

        $dueItems = FeeDueItem::where('student_id', $student->id)
            ->where('fee_type_id', $transportFeeType->id)
            ->get();

        $this->assertGreaterThan(0, $dueItems->count(), 'Transport FeeDueItems should be created during admission');

        // Verify amount matches the plan amount
        $dueItems->each(function ($item) use ($transport) {
            $this->assertEquals($transport['plan']->amount, $item->amount);
        });

        // With auto-default, effective_from_bs=2082-01 → effective_to defaults to 2082-03 (term 1)
        $this->assertEquals(3, $dueItems->count(), 'Should have 3 months of transport FeeDueItems (Jan-Mar)');
    }

    public function test_service_enrollment_after_admission_creates_fee_due_items(): void
    {
        $this->authUser([
            'create-student', 'view-student-service', 'create-student-service',
        ]);
        $this->createMandatoryFeeStructures();
        $transport = $this->createTransportPrerequisites();

        // Admit a student WITHOUT transport first
        $response = $this->post(route('students.store'), [
            'name' => 'Test Student 2',
            'username' => 'teststudent2',
            'email' => 'teststudent2@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'academic_year_id' => $this->year->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
            'has_transport' => false,
            'gender' => 'male',
            'date_of_birth' => '2010-01-01',
        ]);

        $response->assertSessionHas('success');
        $user = User::where('email', 'teststudent2@example.com')->first();
        $this->assertNotNull($user);
        $student = Student::where('user_id', $user->id)->first();
        $this->assertNotNull($student);

        // Verify NO transport FeeDueItems exist yet
        $this->assertDatabaseMissing('fee_types', ['code' => 'TRANSPORT']);

        // Now assign transport via service enrollment
        $enrollResponse = $this->post(
            route('students.enrollments.store', $student->id),
            [
                'academic_year_id' => $this->year->id,
                'fee_service_id' => $transport['service']->id,
                'effective_from_bs' => '2082-04',
                'route_id' => $transport['route']->id,
                'station_id' => $transport['station']->id,
            ]
        );

        $enrollResponse->assertSessionHas('success');

        // Verify FeeType TRANSPORT was auto-created by firstOrCreate
        $this->assertDatabaseHas('fee_types', ['code' => 'TRANSPORT']);

        // Verify FeeDueItems exist for transport (starting from month 4)
        $transportFeeType = FeeType::where('code', 'TRANSPORT')->first();
        $this->assertNotNull($transportFeeType);

        $dueItems = FeeDueItem::where('student_id', $student->id)
            ->where('fee_type_id', $transportFeeType->id)
            ->get();

        // Auto-default: effective_from_bs=2082-04 → effective_to defaults to 2082-06 (term 2)
        $this->assertEquals(3, $dueItems->count(), 'Should have 3 months of transport FeeDueItems (Apr-Jun)');

        $dueItems->each(function ($item) use ($transport) {
            $this->assertEquals($transport['plan']->amount, $item->amount);
        });
    }
}
