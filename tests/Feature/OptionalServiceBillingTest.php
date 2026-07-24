<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Billing\CollectionItem;
use App\Models\Fee\FeeDueItem;
use App\Models\Fee\FeePlan;
use App\Models\Fee\FeeService;
use App\Models\Fee\FeeType;
use App\Models\Fee\StudentServiceEnrollment;
use App\Models\Grade;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAcademicRecord;
use App\Models\Transportation\TransportStation;
use App\Services\Billing\CollectionService;
use App\Services\Billing\OptionalServiceBillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OptionalServiceBillingTest extends TestCase
{
    use RefreshDatabase;

    private AcademicYear $year;
    private Grade $grade;
    private Student $student;
    private FeeService $service;
    private FeePlan $plan;
    private FeeType $feeType;
    private OptionalServiceBillingService $billingService;
    private array $bsMonths;

    protected function setUp(): void
    {
        parent::setUp();

        $this->year = AcademicYear::factory()->create([
            'start_miti' => '2082-01',
            'end_miti' => '2082-12',
        ]);

        $this->grade = Grade::create(['name' => 'Class 1', 'code' => 'GRADE_1']);
        $section = Section::create(['name' => 'A']);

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
            'section_id' => $section->id,
            'roll_no' => 1,
            'status' => 'active',
        ]);

        $this->feeType = FeeType::create([
            'name' => 'Tuition',
            'code' => 'TUITION',
            'frequency' => 'monthly',
            'is_active' => true,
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

        $this->billingService = app(OptionalServiceBillingService::class);

        $this->bsMonths = [
            ['year' => 2082, 'month' => 1],
            ['year' => 2082, 'month' => 2],
            ['year' => 2082, 'month' => 3],
            ['year' => 2082, 'month' => 4],
            ['year' => 2082, 'month' => 5],
            ['year' => 2082, 'month' => 6],
            ['year' => 2082, 'month' => 7],
            ['year' => 2082, 'month' => 8],
            ['year' => 2082, 'month' => 9],
            ['year' => 2082, 'month' => 10],
            ['year' => 2082, 'month' => 11],
            ['year' => 2082, 'month' => 12],
        ];
    }

    public function test_generates_due_items_for_active_enrollment(): void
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

        $count = $this->billingService->generateForStudent(
            $this->student->id,
            $this->year->id,
            $this->bsMonths
        );

        $this->assertEquals(12, $count);

        $this->assertDatabaseHas('fee_due_items', [
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'billing_year' => 2082,
            'billing_month' => 1,
            'amount' => 1000,
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('fee_due_items', [
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'billing_year' => 2082,
            'billing_month' => 12,
            'amount' => 1000,
            'status' => 'pending',
        ]);
    }

    public function test_is_idempotent(): void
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

        $firstCount = $this->billingService->generateForStudent(
            $this->student->id,
            $this->year->id,
            $this->bsMonths
        );

        $secondCount = $this->billingService->generateForStudent(
            $this->student->id,
            $this->year->id,
            $this->bsMonths
        );

        $this->assertEquals(12, $firstCount);
        $this->assertEquals(0, $secondCount);
    }

    public function test_respects_enrollment_dates(): void
    {
        StudentServiceEnrollment::create([
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $this->service->id,
            'fee_plan_id' => $this->plan->id,
            'enrolled_amount' => 1000,
            'effective_from_bs' => '2082-04',
            'effective_to_bs' => '2082-08',
            'status' => 'active',
        ]);

        $count = $this->billingService->generateForStudent(
            $this->student->id,
            $this->year->id,
            $this->bsMonths
        );

        $this->assertEquals(5, $count);

        $this->assertDatabaseMissing('fee_due_items', [
            'student_id' => $this->student->id,
            'billing_month' => 3,
        ]);

        $this->assertDatabaseHas('fee_due_items', [
            'student_id' => $this->student->id,
            'billing_year' => 2082,
            'billing_month' => 4,
        ]);
    }

    public function test_skips_closed_enrollments(): void
    {
        StudentServiceEnrollment::create([
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $this->service->id,
            'fee_plan_id' => $this->plan->id,
            'enrolled_amount' => 1000,
            'effective_from_bs' => '2082-01',
            'status' => 'closed',
        ]);

        $count = $this->billingService->generateForStudent(
            $this->student->id,
            $this->year->id,
            $this->bsMonths
        );

        $this->assertEquals(0, $count);
    }

    public function test_generates_one_item_for_yearly_plan(): void
    {
        $yearlyPlan = FeePlan::create([
            'fee_service_id' => $this->service->id,
            'academic_year_id' => $this->year->id,
            'grade_id' => null,
            'name' => 'Yearly Plan',
            'amount' => 12000,
            'billing_frequency' => 'yearly',
            'effective_from_bs' => '2082-01',
            'is_active' => true,
        ]);

        StudentServiceEnrollment::create([
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $this->service->id,
            'fee_plan_id' => $yearlyPlan->id,
            'enrolled_amount' => 12000,
            'effective_from_bs' => '2082-01',
            'status' => 'active',
        ]);

        $count = $this->billingService->generateForStudent(
            $this->student->id,
            $this->year->id,
            $this->bsMonths
        );

        $this->assertEquals(1, $count);
        $this->assertDatabaseHas('fee_due_items', [
            'student_id' => $this->student->id,
            'billing_year' => 2082,
            'billing_month' => 1,
            'amount' => 12000,
        ]);
    }

    public function test_generates_one_item_for_one_time_plan(): void
    {
        $oneTimePlan = FeePlan::create([
            'fee_service_id' => $this->service->id,
            'academic_year_id' => $this->year->id,
            'grade_id' => null,
            'name' => 'One Time Plan',
            'amount' => 5000,
            'billing_frequency' => 'one_time',
            'effective_from_bs' => '2082-01',
            'is_active' => true,
        ]);

        StudentServiceEnrollment::create([
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $this->service->id,
            'fee_plan_id' => $oneTimePlan->id,
            'enrolled_amount' => 5000,
            'effective_from_bs' => '2082-04',
            'status' => 'active',
        ]);

        $count = $this->billingService->generateForStudent(
            $this->student->id,
            $this->year->id,
            $this->bsMonths
        );

        $this->assertEquals(1, $count);
        $this->assertDatabaseHas('fee_due_items', [
            'student_id' => $this->student->id,
            'billing_year' => 2082,
            'billing_month' => 4,
            'amount' => 5000,
        ]);
    }

    public function test_generates_four_term_items(): void
    {
        $termPlan = FeePlan::create([
            'fee_service_id' => $this->service->id,
            'academic_year_id' => $this->year->id,
            'grade_id' => null,
            'name' => 'Term Plan',
            'amount' => 3000,
            'billing_frequency' => 'term',
            'effective_from_bs' => '2082-01',
            'is_active' => true,
        ]);

        StudentServiceEnrollment::create([
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $this->service->id,
            'fee_plan_id' => $termPlan->id,
            'enrolled_amount' => 3000,
            'effective_from_bs' => '2082-01',
            'status' => 'active',
        ]);

        $count = $this->billingService->generateForStudent(
            $this->student->id,
            $this->year->id,
            $this->bsMonths
        );

        $this->assertEquals(4, $count);
        $this->assertDatabaseHas('fee_due_items', [
            'student_id' => $this->student->id,
            'billing_year' => 2082,
            'billing_month' => 3,
            'amount' => 3000,
        ]);
        $this->assertDatabaseHas('fee_due_items', [
            'student_id' => $this->student->id,
            'billing_year' => 2082,
            'billing_month' => 6,
            'amount' => 3000,
        ]);
        $this->assertDatabaseHas('fee_due_items', [
            'student_id' => $this->student->id,
            'billing_year' => 2082,
            'billing_month' => 9,
            'amount' => 3000,
        ]);
        $this->assertDatabaseHas('fee_due_items', [
            'student_id' => $this->student->id,
            'billing_year' => 2082,
            'billing_month' => 12,
            'amount' => 3000,
        ]);
    }

    public function test_term_respects_enrollment_date_range(): void
    {
        $termPlan = FeePlan::create([
            'fee_service_id' => $this->service->id,
            'academic_year_id' => $this->year->id,
            'grade_id' => null,
            'name' => 'Term Plan Range',
            'amount' => 3000,
            'billing_frequency' => 'term',
            'effective_from_bs' => '2082-01',
            'is_active' => true,
        ]);

        StudentServiceEnrollment::create([
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $this->service->id,
            'fee_plan_id' => $termPlan->id,
            'enrolled_amount' => 3000,
            'effective_from_bs' => '2082-05',
            'effective_to_bs' => '2082-08',
            'status' => 'active',
        ]);

        $count = $this->billingService->generateForStudent(
            $this->student->id,
            $this->year->id,
            $this->bsMonths
        );

        $this->assertEquals(1, $count);
        $this->assertDatabaseHas('fee_due_items', [
            'student_id' => $this->student->id,
            'billing_year' => 2082,
            'billing_month' => 6,
            'amount' => 3000,
        ]);
        $this->assertDatabaseMissing('fee_due_items', [
            'student_id' => $this->student->id,
            'billing_month' => 3,
        ]);
        $this->assertDatabaseMissing('fee_due_items', [
            'student_id' => $this->student->id,
            'billing_month' => 9,
        ]);
    }

    public function test_generate_for_all_creates_due_items_for_all_students(): void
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

        $student2 = Student::create([
            'name' => 'Student Two',
            'student_code' => 'STU002',
            'registration_no' => 'REG-002',
            'gender' => 'female',
            'date_of_birth' => '2011-01-01',
        ]);

        StudentAcademicRecord::create([
            'student_id' => $student2->id,
            'academic_year_id' => $this->year->id,
            'grade_id' => $this->grade->id,
            'section_id' => Section::create(['name' => 'B'])->id,
            'roll_no' => 2,
            'status' => 'active',
        ]);

        StudentServiceEnrollment::create([
            'student_id' => $student2->id,
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $this->service->id,
            'fee_plan_id' => $this->plan->id,
            'enrolled_amount' => 1000,
            'effective_from_bs' => '2082-03',
            'effective_to_bs' => '2082-06',
            'status' => 'active',
        ]);

        $total = $this->billingService->generateForAll($this->year->id, $this->bsMonths);

        // Student 1: 12 months, Student 2: 4 months
        $this->assertEquals(16, $total);

        $this->assertEquals(
            12,
            FeeDueItem::where('student_id', $this->student->id)->count()
        );

        $this->assertEquals(
            4,
            FeeDueItem::where('student_id', $student2->id)->count()
        );
    }

    public function test_cancel_optional_service_item(): void
    {
        $this->authUser();

        $enrollment = StudentServiceEnrollment::create([
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $this->service->id,
            'fee_plan_id' => $this->plan->id,
            'enrolled_amount' => 1000,
            'effective_from_bs' => '2082-01',
            'status' => 'active',
        ]);

        $this->billingService->generateForStudent(
            $this->student->id,
            $this->year->id,
            [['year' => 2082, 'month' => 1]]
        );

        $dueItem = FeeDueItem::where('student_id', $this->student->id)->first();
        $this->assertNotNull($dueItem);

        $collectionService = app(CollectionService::class);

        $collection = $collectionService->collect(
            $this->student,
            $this->year->id,
            [
                [
                    'fee_due_item_id' => $dueItem->id,
                    'amount_paid' => $dueItem->amount,
                    'billing_year' => $dueItem->billing_year,
                    'billing_month' => $dueItem->billing_month,
                ],
            ],
            'cash',
        );

        $dueItem->refresh();
        $this->assertEquals(1000, $dueItem->paid_amount);
        $this->assertEquals('paid', $dueItem->status);

        $collectionService->cancel($collection, 'Test cancellation');

        $dueItem->refresh();
        $this->assertEquals(0, $dueItem->paid_amount);
        $this->assertEquals('pending', $dueItem->status);
    }

    public function test_optional_service_item_appears_in_pending_fees(): void
    {
        $this->year->update(['is_active' => true]);

        StudentServiceEnrollment::create([
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $this->service->id,
            'fee_plan_id' => $this->plan->id,
            'enrolled_amount' => 1000,
            'effective_from_bs' => '2082-01',
            'status' => 'active',
        ]);

        $this->billingService->generateForStudent(
            $this->student->id,
            $this->year->id,
            [['year' => 2082, 'month' => 1]]
        );

        $pendingFees = app(CollectionService::class)->getPendingFees($this->student);

        $this->assertCount(1, $pendingFees);
        $this->assertEquals(1000, $pendingFees[0]['balance']);
    }

    public function test_student_fees_endpoint_returns_optional_service_items(): void
    {
        $this->authUser(['create-billing']);

        $this->year->update(['is_active' => true]);

        // Create a FeeService and FeeType with matching code
        $transportService = FeeService::create([
            'name' => 'Transport',
            'code' => 'TRANSPORT',
            'category' => 'transport',
            'is_active' => true,
        ]);
        $transportType = FeeType::create([
            'name' => 'Transport Fee',
            'code' => 'TRANSPORT',
            'frequency' => 'monthly',
            'is_active' => true,
        ]);
        $transportPlan = FeePlan::create([
            'fee_service_id' => $transportService->id,
            'academic_year_id' => $this->year->id,
            'grade_id' => $this->grade->id,
            'name' => 'Route A',
            'amount' => 500,
            'billing_frequency' => 'monthly',
            'effective_from_bs' => '2082-01',
            'is_active' => true,
        ]);

        // Create active transport enrollment
        StudentServiceEnrollment::create([
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $transportService->id,
            'fee_plan_id' => $transportPlan->id,
            'enrolled_amount' => 500,
            'effective_from_bs' => '2082-01',
            'status' => 'active',
        ]);

        // Create mandatory FeeAssignment to simulate existing assignments
        $mandatoryType = FeeType::create([
            'name' => 'Monthly Fee',
            'code' => 'MONTHLY',
            'frequency' => 'monthly',
            'is_active' => true,
        ]);
        \App\Models\Fee\FeeAssignment::create([
            'student_id' => $this->student->id,
            'fee_type_id' => $mandatoryType->id,
            'academic_year_id' => $this->year->id,
            'original_amount' => 2000,
            'final_amount' => 2000,
            'paid_amount' => 0,
            'status' => 'pending',
        ]);

        // Now call the studentFees endpoint (same route Vue calls)
        $response = $this->getJson(route('billing.invoices.student-fees', [
            'student' => $this->student->id,
            'academic_year_id' => $this->year->id,
        ]));

        $response->assertOk();
        $response->assertJsonStructure(['due_items']);

        $dueItems = $response->json('due_items');
        $transportItems = array_filter($dueItems, fn($item) => $item['fee_type_code'] === 'TRANSPORT');

        $this->assertNotEmpty($transportItems, 'Transport items should appear in student fees response');
        $this->assertEquals(500, $transportItems[array_key_first($transportItems)]['amount']);
    }

    public function test_auto_created_fee_type_has_discountable_false(): void
    {
        $customService = FeeService::create([
            'name' => 'Custom Service',
            'code' => 'CUSTOM_TEST',
            'category' => 'academics',
            'is_active' => true,
        ]);

        $customPlan = FeePlan::create([
            'fee_service_id' => $customService->id,
            'academic_year_id' => $this->year->id,
            'grade_id' => $this->grade->id,
            'name' => 'Custom Plan',
            'amount' => 500,
            'billing_frequency' => 'monthly',
            'effective_from_bs' => '2082-01',
            'is_active' => true,
        ]);

        $this->assertDatabaseMissing('fee_types', ['code' => 'CUSTOM_TEST']);

        StudentServiceEnrollment::create([
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $customService->id,
            'fee_plan_id' => $customPlan->id,
            'enrolled_amount' => 500,
            'effective_from_bs' => '2082-01',
            'status' => 'active',
        ]);

        $this->billingService->generateForStudent(
            $this->student->id,
            $this->year->id,
            [['year' => 2082, 'month' => 1]]
        );

        $this->assertDatabaseHas('fee_types', [
            'code' => 'CUSTOM_TEST',
            'discountable' => false,
        ]);
    }

    public function test_auto_created_fee_type_does_not_overwrite_existing_discountable(): void
    {
        FeeType::create([
            'name' => 'Custom Fee',
            'code' => 'CUSTOM_TEST2',
            'frequency' => 'monthly',
            'is_active' => true,
            'discountable' => true,
        ]);

        $customService = FeeService::create([
            'name' => 'Custom Service 2',
            'code' => 'CUSTOM_TEST2',
            'category' => 'academics',
            'is_active' => true,
        ]);

        $customPlan = FeePlan::create([
            'fee_service_id' => $customService->id,
            'academic_year_id' => $this->year->id,
            'grade_id' => $this->grade->id,
            'name' => 'Custom Plan 2',
            'amount' => 500,
            'billing_frequency' => 'monthly',
            'effective_from_bs' => '2082-01',
            'is_active' => true,
        ]);

        StudentServiceEnrollment::create([
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $customService->id,
            'fee_plan_id' => $customPlan->id,
            'enrolled_amount' => 500,
            'effective_from_bs' => '2082-01',
            'status' => 'active',
        ]);

        $this->billingService->generateForStudent(
            $this->student->id,
            $this->year->id,
            [['year' => 2082, 'month' => 1]]
        );

        $this->assertDatabaseHas('fee_types', [
            'code' => 'CUSTOM_TEST2',
            'discountable' => true,
        ]);
    }

    public function test_yearly_plan_uses_effective_from_month(): void
    {
        $yearlyPlan = FeePlan::create([
            'fee_service_id' => $this->service->id,
            'academic_year_id' => $this->year->id,
            'grade_id' => null,
            'name' => 'Yearly Mid-Year',
            'amount' => 6000,
            'billing_frequency' => 'yearly',
            'effective_from_bs' => '2082-01',
            'is_active' => true,
        ]);

        StudentServiceEnrollment::create([
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $this->service->id,
            'fee_plan_id' => $yearlyPlan->id,
            'enrolled_amount' => 6000,
            'effective_from_bs' => '2082-07',
            'status' => 'active',
        ]);

        $count = $this->billingService->generateForStudent(
            $this->student->id,
            $this->year->id,
            $this->bsMonths
        );

        $this->assertEquals(1, $count);
        $this->assertDatabaseHas('fee_due_items', [
            'student_id' => $this->student->id,
            'billing_year' => 2082,
            'billing_month' => 7,
            'amount' => 6000,
        ]);
        $this->assertDatabaseMissing('fee_due_items', [
            'student_id' => $this->student->id,
            'billing_month' => 1,
        ]);
    }

    public function test_switch_transport_mid_year_does_not_duplicate(): void
    {
        $enrollment1 = StudentServiceEnrollment::create([
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $this->service->id,
            'fee_plan_id' => $this->plan->id,
            'enrolled_amount' => 1000,
            'effective_from_bs' => '2082-01',
            'effective_to_bs' => '2082-06',
            'status' => 'active',
        ]);

        $this->billingService->generateForStudent(
            $this->student->id,
            $this->year->id,
            $this->bsMonths
        );

        $firstCount = FeeDueItem::where('student_id', $this->student->id)->count();
        $this->assertEquals(6, $firstCount);

        // Close first enrollment, create second with different rate
        $enrollment1->update(['status' => 'closed']);

        $enrollment2 = StudentServiceEnrollment::create([
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $this->service->id,
            'fee_plan_id' => $this->plan->id,
            'enrolled_amount' => 1200,
            'effective_from_bs' => '2082-07',
            'status' => 'active',
        ]);

        $this->billingService->generateForStudent(
            $this->student->id,
            $this->year->id,
            $this->bsMonths
        );

        $secondCount = FeeDueItem::where('student_id', $this->student->id)->count();
        $this->assertEquals(12, $secondCount);

        $itemForMonth7 = FeeDueItem::where('student_id', $this->student->id)
            ->where('billing_month', 7)
            ->first();
        $this->assertNotNull($itemForMonth7, 'Month 7 FeeDueItem should exist');
        $this->assertEquals($enrollment2->id, $itemForMonth7->student_service_enrollment_id, 'Month 7 should belong to enrollment2');
        $this->assertEquals(1000.0, (float) $itemForMonth7->amount, 'Amount comes from plan (1000), not enrolled_amount');
        $this->assertDatabaseHas('fee_due_items', [
            'student_id' => $this->student->id,
            'billing_month' => 6,
            'student_service_enrollment_id' => $enrollment1->id,
            'amount' => 1000,
        ]);
    }

    public function test_discount_cap_validation_throws_on_excess(): void
    {
        $this->authUser(['create-billing']);
        $this->year->update(['is_active' => true]);

        $monthlyFeeType = FeeType::create([
            'name' => 'Monthly Fee',
            'code' => 'MONTHLY_FEE',
            'frequency' => 'monthly',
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

        $this->billingService->generateForStudent(
            $this->student->id,
            $this->year->id,
            [['year' => 2082, 'month' => 1]]
        );

        $dueItem = FeeDueItem::where('student_id', $this->student->id)->first();

        $collectionService = app(CollectionService::class);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('exceeds total MONTHLY_FEE balance');

        $collectionService->collect(
            $this->student,
            $this->year->id,
            [
                [
                    'fee_due_item_id' => $dueItem->id,
                    'amount_paid' => 500,
                    'billing_year' => $dueItem->billing_year,
                    'billing_month' => $dueItem->billing_month,
                ],
            ],
            'cash',
            2000, // discount exceeds Rs. 1000 balance
        );
    }

    public function test_discount_cap_validation_allows_valid_discount(): void
    {
        $this->authUser(['create-billing']);
        $this->year->update(['is_active' => true]);

        $monthlyFeeType = FeeType::create([
            'name' => 'Monthly Fee',
            'code' => 'MONTHLY_FEE',
            'frequency' => 'monthly',
            'is_active' => true,
        ]);

        FeeDueItem::create([
            'student_id' => $this->student->id,
            'fee_type_id' => $monthlyFeeType->id,
            'academic_year_id' => $this->year->id,
            'billing_year' => 2082,
            'billing_month' => 1,
            'amount' => 1000,
            'paid_amount' => 0,
            'status' => 'pending',
        ]);

        $dueItem = FeeDueItem::where('student_id', $this->student->id)->first();

        $collectionService = app(CollectionService::class);

        $collection = $collectionService->collect(
            $this->student,
            $this->year->id,
            [
                [
                    'fee_due_item_id' => $dueItem->id,
                    'amount_paid' => 500,
                    'billing_year' => $dueItem->billing_year,
                    'billing_month' => $dueItem->billing_month,
                ],
            ],
            'cash',
            500, // discount equals balance — exactly valid
        );

        $this->assertNotNull($collection);
        $this->assertEquals(500, $collection->discount_amount);
    }

    public function test_fee_due_item_status_updates_correctly(): void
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

        $this->billingService->generateForStudent(
            $this->student->id,
            $this->year->id,
            [['year' => 2082, 'month' => 1]]
        );

        $dueItem = FeeDueItem::where('student_id', $this->student->id)->first();
        $this->assertEquals('pending', $dueItem->status);

        $dueItem->increment('paid_amount', 500);
        $dueItem->refresh();
        $dueItem->recalculateStatus();
        $dueItem->refresh();
        $this->assertEquals('partial', $dueItem->status);

        $dueItem->increment('paid_amount', 500);
        $dueItem->refresh();
        $dueItem->recalculateStatus();
        $dueItem->refresh();
        $this->assertEquals('paid', $dueItem->status);

        $dueItem->decrement('paid_amount', 1000);
        $dueItem->refresh();
        $dueItem->recalculateStatus();
        $dueItem->refresh();
        $this->assertEquals('pending', $dueItem->status);
    }

    public function test_fee_due_item_recursion_guard_prevents_infinite_loop(): void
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

        $this->billingService->generateForStudent(
            $this->student->id,
            $this->year->id,
            [['year' => 2082, 'month' => 1]]
        );

        $dueItem = FeeDueItem::where('student_id', $this->student->id)->first();

        $dueItem->increment('paid_amount', 500);
        $dueItem->refresh();

        $this->assertSame(500.0, (float) $dueItem->paid_amount);

        $dueItem->applyDiscount(500);
        $dueItem->refresh();

        $this->assertSame(500.0, (float) $dueItem->discount_amount);
        $this->assertEquals('paid', $dueItem->status);
    }

    public function test_apply_discount_prevents_excess_discount(): void
    {
        $this->authUser(['create-billing']);
        $this->year->update(['is_active' => true]);

        StudentServiceEnrollment::create([
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $this->service->id,
            'fee_plan_id' => $this->plan->id,
            'enrolled_amount' => 1000,
            'effective_from_bs' => '2082-01',
            'status' => 'active',
        ]);

        $this->billingService->generateForStudent(
            $this->student->id,
            $this->year->id,
            [['year' => 2082, 'month' => 1]]
        );

        $dueItem = FeeDueItem::where('student_id', $this->student->id)->first();
        $this->assertNotNull($dueItem);

        $dueItem->increment('paid_amount', 200);
        $dueItem->refresh();

        $dueItem->applyDiscount(100);
        $dueItem->refresh();
        $this->assertSame(100.0, (float) $dueItem->discount_amount);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('exceeds the remaining due balance');
        $dueItem->applyDiscount(999);
    }

    public function test_collect_stores_fee_due_item_id_on_collection_item(): void
    {
        $this->authUser(['create-billing']);
        $this->year->update(['is_active' => true]);

        $enrollment = StudentServiceEnrollment::create([
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $this->service->id,
            'fee_plan_id' => $this->plan->id,
            'enrolled_amount' => 1000,
            'effective_from_bs' => '2082-01',
            'status' => 'active',
        ]);

        $this->billingService->generateForStudent(
            $this->student->id,
            $this->year->id,
            [['year' => 2082, 'month' => 1]]
        );

        $dueItem = FeeDueItem::where('student_id', $this->student->id)->first();
        $this->assertNotNull($dueItem);

        $collectionService = app(CollectionService::class);

        $collection = $collectionService->collect(
            $this->student,
            $this->year->id,
            [
                [
                    'fee_due_item_id' => $dueItem->id,
                    'amount_paid' => 500,
                    'billing_year' => $dueItem->billing_year,
                    'billing_month' => $dueItem->billing_month,
                ],
            ],
            'cash',
        );

        $collectionItem = CollectionItem::where('fee_collection_id', $collection->id)->first();
        $this->assertNotNull($collectionItem);
        $this->assertEquals($dueItem->id, $collectionItem->fee_due_item_id, 'CollectionItem should store the fee_due_item_id');
    }

    public function test_cancel_uses_fee_due_item_id_directly(): void
    {
        $this->authUser(['create-billing']);
        $this->year->update(['is_active' => true]);

        StudentServiceEnrollment::create([
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'fee_service_id' => $this->service->id,
            'fee_plan_id' => $this->plan->id,
            'enrolled_amount' => 1000,
            'effective_from_bs' => '2082-01',
            'status' => 'active',
        ]);

        $this->billingService->generateForStudent(
            $this->student->id,
            $this->year->id,
            [['year' => 2082, 'month' => 1]]
        );

        $dueItem = FeeDueItem::where('student_id', $this->student->id)->first();
        $this->assertNotNull($dueItem);

        $collectionService = app(CollectionService::class);

        $collection = $collectionService->collect(
            $this->student,
            $this->year->id,
            [
                [
                    'fee_due_item_id' => $dueItem->id,
                    'amount_paid' => $dueItem->amount,
                    'billing_year' => $dueItem->billing_year,
                    'billing_month' => $dueItem->billing_month,
                ],
            ],
            'cash',
        );

        $dueItem->refresh();
        $this->assertEquals($dueItem->amount, $dueItem->paid_amount);
        $this->assertEquals('paid', $dueItem->status);

        $collectionService->cancel($collection, 'Test cancellation');

        $dueItem->refresh();
        $this->assertEquals(0, $dueItem->paid_amount);
        $this->assertEquals('pending', $dueItem->status);
    }
}
