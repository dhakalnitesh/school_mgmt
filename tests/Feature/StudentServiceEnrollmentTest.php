<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Fee\FeePlan;
use App\Models\Fee\FeeService;
use App\Models\Fee\FeeDueItem;
use App\Models\Fee\FeeType;
use App\Models\Fee\StudentServiceEnrollment;
use App\Models\Grade;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAcademicRecord;
use App\Models\Transportation\TransportRoute;
use App\Models\Transportation\TransportStation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentServiceEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    private AcademicYear $year;
    private Grade $grade;
    private Section $section;
    private Student $student;
    private FeeService $service;
    private FeePlan $plan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authUser([
            'view-student-service', 'create-student-service',
            'edit-student-service', 'delete-student-service',
        ]);

        $this->year = AcademicYear::factory()->create();
        $this->grade = Grade::create(['name' => 'Class 1', 'code' => 'GRADE_1']);
        $this->section = Section::create(['name' => 'A']);
        $this->student = Student::create([
            'name' => 'Test Student',
            'student_code' => 'STU001',
            'registration_no' => 'REG-001',
            'gender' => 'male',
            'date_of_birth' => '2010-01-01',
        ]);
        StudentAcademicRecord::create([
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
            'roll_no' => 1,
            'status' => 'active',
        ]);
        $this->service = FeeService::create([
            'name' => 'Tuition',
            'code' => 'TUITION',
            'category' => 'academics',
            'is_active' => true,
        ]);
        $this->plan = FeePlan::create([
            'fee_service_id' => $this->service->id,
            'academic_year_id' => $this->year->id,
            'grade_id' => $this->grade->id,
            'name' => 'Evening Batch',
            'amount' => 1000,
            'billing_frequency' => 'monthly',
            'effective_from_bs' => '2082-01',
            'is_active' => true,
        ]);
    }

    public function test_index_filters_by_academic_year_grade_section(): void
    {
        $grade2 = Grade::create(['name' => 'Class 2', 'code' => 'GRADE_2']);
        $sectionB = Section::create(['name' => 'B']);
        $student2 = Student::create([
            'name' => 'Other Student',
            'student_code' => 'STU002',
            'registration_no' => 'REG-002',
            'gender' => 'female',
            'date_of_birth' => '2011-01-01',
        ]);
        StudentAcademicRecord::create([
            'student_id' => $student2->id,
            'academic_year_id' => $this->year->id,
            'grade_id' => $grade2->id,
            'section_id' => $sectionB->id,
            'roll_no' => 2,
            'status' => 'active',
        ]);

        $this->get(route('fee.service-enrollments', [
            'academic_year_id' => $this->year->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
        ]))->assertOk()
            ->assertSee('Test Student')
            ->assertDontSee('Other Student');
    }

    public function test_index_filters_by_service(): void
    {
        $service2 = FeeService::create([
            'name' => 'Transport',
            'code' => 'TRANSPORT',
            'category' => 'transport',
            'is_active' => true,
        ]);
        $plan2 = FeePlan::create([
            'fee_service_id' => $service2->id,
            'academic_year_id' => $this->year->id,
            'name' => 'Station A',
            'amount' => 500,
            'billing_frequency' => 'monthly',
            'effective_from_bs' => '2082-01',
            'is_active' => true,
        ]);

        StudentServiceEnrollment::create([
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $this->service->id,
            'fee_plan_id' => $this->plan->id,
            'enrolled_amount' => 1000,
            'effective_from_bs' => '2082-01',
            'status' => 'active',
        ]);

        $student2 = Student::create([
            'name' => 'Other Student',
            'student_code' => 'STU002',
            'registration_no' => 'REG-002',
            'gender' => 'female',
            'date_of_birth' => '2011-01-01',
        ]);
        StudentAcademicRecord::create([
            'student_id' => $student2->id,
            'academic_year_id' => $this->year->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
            'roll_no' => 2,
            'status' => 'active',
        ]);
        StudentServiceEnrollment::create([
            'student_id' => $student2->id,
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $service2->id,
            'fee_plan_id' => $plan2->id,
            'enrolled_amount' => 500,
            'effective_from_bs' => '2082-01',
            'status' => 'active',
        ]);

        $this->get(route('fee.service-enrollments', [
            'fee_service_id' => $this->service->id,
        ]))->assertOk()
            ->assertSee('Test Student')
            ->assertDontSee('Other Student');
    }

    public function test_index_search_by_name(): void
    {
        Student::create([
            'name' => 'Zara Unique',
            'student_code' => 'STU099',
            'registration_no' => 'REG-099',
            'gender' => 'female',
            'date_of_birth' => '2012-01-01',
        ]);

        $this->get(route('fee.service-enrollments', [
            'search' => 'Zara',
        ]))->assertOk()
            ->assertSee('Zara Unique')
            ->assertDontSee('Test Student');
    }

    public function test_store_creates_enrollment(): void
    {
        $this->post(route('students.enrollments.store', $this->student->id), [
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $this->service->id,
            'grade_id' => $this->grade->id,
            'effective_from_bs' => '2082-04',
        ]);

        $this->assertDatabaseHas('student_service_enrollments', [
            'student_id' => $this->student->id,
            'fee_service_id' => $this->service->id,
            'enrolled_amount' => 1000,
            'status' => 'active',
        ]);
    }

    public function test_store_auto_closes_previous_active_enrollment(): void
    {
        StudentServiceEnrollment::create([
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $this->service->id,
            'fee_plan_id' => $this->plan->id,
            'enrolled_amount' => 1000,
            'effective_from_bs' => '2082-01',
            'status' => 'active',
        ]);

        $this->post(route('students.enrollments.store', $this->student->id), [
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $this->service->id,
            'grade_id' => $this->grade->id,
            'effective_from_bs' => '2082-04',
        ]);

        $this->assertEquals(
            1,
            StudentServiceEnrollment::where('student_id', $this->student->id)
                ->where('status', 'active')->count()
        );

        $this->assertEquals(
            1,
            StudentServiceEnrollment::where('student_id', $this->student->id)
                ->where('status', 'closed')->count()
        );
    }

    public function test_store_validates_required_fields(): void
    {
        $this->post(route('students.enrollments.store', $this->student->id), [])
            ->assertSessionHasErrors(['academic_year_id', 'fee_service_id', 'effective_from_bs']);
    }

    public function test_store_creates_transport_assignment_for_transport_service(): void
    {
        $transportService = FeeService::create([
            'name' => 'Transport',
            'code' => 'TRANSPORT',
            'category' => 'transport',
            'is_active' => true,
        ]);
        $transportPlan = FeePlan::create([
            'fee_service_id' => $transportService->id,
            'academic_year_id' => $this->year->id,
            'name' => 'Station A',
            'amount' => 500,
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
            'fee' => 500,
            'pickup_time' => '07:00',
            'drop_time' => '15:00',
            'status' => 'active',
        ]);

        $this->post(route('students.enrollments.store', $this->student->id), [
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $transportService->id,
            'effective_from_bs' => '2082-04',
            'route_id' => $route->id,
            'station_id' => $station->id,
        ]);

        $enrollment = StudentServiceEnrollment::where('student_id', $this->student->id)->first();
        $this->assertNotNull($enrollment);

        $this->assertDatabaseHas('transport_assignments', [
            'student_service_enrollment_id' => $enrollment->id,
            'route_id' => $route->id,
            'station_id' => $station->id,
            'pick_up_time' => '07:00',
            'drop_time' => '15:00',
        ]);
    }

    public function test_update_closes_enrollment(): void
    {
        $enrollment = StudentServiceEnrollment::create([
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $this->service->id,
            'fee_plan_id' => $this->plan->id,
            'enrolled_amount' => 1000,
            'effective_from_bs' => '2082-01',
            'status' => 'active',
        ]);

        $this->put(route('enrollments.update', $enrollment->id), [
            'effective_to_bs' => '2082-06',
            'remarks' => 'Student left the program',
        ]);

        $enrollment->refresh();
        $this->assertEquals('closed', $enrollment->status);
        $this->assertEquals('2082-06', $enrollment->effective_to_bs);
        $this->assertNotNull($enrollment->closed_by);
    }

    public function test_update_requires_remarks(): void
    {
        $enrollment = StudentServiceEnrollment::create([
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $this->service->id,
            'fee_plan_id' => $this->plan->id,
            'enrolled_amount' => 1000,
            'effective_from_bs' => '2082-01',
            'status' => 'active',
        ]);

        $this->put(route('enrollments.update', $enrollment->id), [
            'effective_to_bs' => '2082-06',
        ])->assertSessionHasErrors('remarks');
    }

    public function test_destroy_fails_when_billing_records_exist(): void
    {
        $enrollment = StudentServiceEnrollment::create([
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $this->service->id,
            'fee_plan_id' => $this->plan->id,
            'enrolled_amount' => 1000,
            'effective_from_bs' => '2082-01',
            'status' => 'active',
        ]);

        $feeType = FeeType::create([
            'name' => 'Monthly Fee',
            'code' => 'MONTHLY',
            'frequency' => 'monthly',
            'is_active' => true,
        ]);

        FeeDueItem::create([
            'student_id' => $this->student->id,
            'fee_type_id' => $feeType->id,
            'academic_year_id' => $this->year->id,
            'billing_year' => 2082,
            'billing_month' => 1,
            'amount' => 1000,
            'status' => 'pending',
            'student_service_enrollment_id' => $enrollment->id,
        ]);

        $this->delete(route('enrollments.destroy', $enrollment->id));
        $this->assertDatabaseHas('student_service_enrollments', ['id' => $enrollment->id]);
    }

    public function test_destroy_deletes_enrollment_without_billing_records(): void
    {
        $enrollment = StudentServiceEnrollment::create([
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $this->service->id,
            'fee_plan_id' => $this->plan->id,
            'enrolled_amount' => 1000,
            'effective_from_bs' => '2082-01',
            'status' => 'active',
        ]);

        $this->delete(route('enrollments.destroy', $enrollment->id));
        $this->assertDatabaseMissing('student_service_enrollments', ['id' => $enrollment->id]);
    }

    public function test_batch_close_closes_multiple_enrollments(): void
    {
        $service2 = FeeService::create([
            'name' => 'Transport',
            'code' => 'TRANSPORT',
            'category' => 'transport',
            'is_active' => true,
        ]);
        $plan2 = FeePlan::create([
            'fee_service_id' => $service2->id,
            'academic_year_id' => $this->year->id,
            'name' => 'Station A',
            'amount' => 500,
            'billing_frequency' => 'monthly',
            'effective_from_bs' => '2082-01',
            'is_active' => true,
        ]);

        $enrollment1 = StudentServiceEnrollment::create([
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $this->service->id,
            'fee_plan_id' => $this->plan->id,
            'enrolled_amount' => 1000,
            'effective_from_bs' => '2082-01',
            'status' => 'active',
        ]);

        $enrollment2 = StudentServiceEnrollment::create([
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $service2->id,
            'fee_plan_id' => $plan2->id,
            'enrolled_amount' => 500,
            'effective_from_bs' => '2082-03',
            'status' => 'active',
        ]);

        $this->post(route('enrollments.batch-close'), [
            'closes' => [
                ['id' => $enrollment1->id, 'effective_to_bs' => '2082-06', 'remarks' => 'Left program'],
                ['id' => $enrollment2->id, 'effective_to_bs' => '2082-12', 'remarks' => 'No longer need transport'],
            ],
        ]);

        $this->assertDatabaseHas('student_service_enrollments', [
            'id' => $enrollment1->id,
            'status' => 'closed',
            'effective_to_bs' => '2082-06',
            'remarks' => 'Left program',
        ]);

        $this->assertDatabaseHas('student_service_enrollments', [
            'id' => $enrollment2->id,
            'status' => 'closed',
            'effective_to_bs' => '2082-12',
            'remarks' => 'No longer need transport',
        ]);

        $enrollment1->refresh();
        $this->assertNotNull($enrollment1->closed_by);
    }

    public function test_batch_close_validates_end_date_must_be_on_or_after_effective_from(): void
    {
        $enrollment = StudentServiceEnrollment::create([
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $this->service->id,
            'fee_plan_id' => $this->plan->id,
            'enrolled_amount' => 1000,
            'effective_from_bs' => '2082-05',
            'status' => 'active',
        ]);

        $this->post(route('enrollments.batch-close'), [
            'closes' => [
                ['id' => $enrollment->id, 'effective_to_bs' => '2082-03', 'remarks' => 'Test'],
            ],
        ])->assertSessionHasErrors(['closes.0.effective_to_bs']);

        $enrollment->refresh();
        $this->assertEquals('active', $enrollment->status);
    }

    public function test_batch_close_requires_remarks(): void
    {
        $enrollment = StudentServiceEnrollment::create([
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $this->service->id,
            'fee_plan_id' => $this->plan->id,
            'enrolled_amount' => 1000,
            'effective_from_bs' => '2082-01',
            'status' => 'active',
        ]);

        $this->post(route('enrollments.batch-close'), [
            'closes' => [
                ['id' => $enrollment->id, 'effective_to_bs' => '2082-06'],
            ],
        ])->assertSessionHasErrors(['closes.0.remarks']);
    }

    public function test_batch_close_validates_min_one_close(): void
    {
        $this->post(route('enrollments.batch-close'), [
            'closes' => [],
        ])->assertSessionHasErrors(['closes']);
    }
}
