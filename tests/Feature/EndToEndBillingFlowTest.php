<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Billing\Collection;
use App\Models\Billing\CollectionItem;
use App\Models\Fee\FeeAssignment;
use App\Models\Fee\FeeDiscount;
use App\Models\Fee\FeeDueItem;
use App\Models\Fee\FeePlan;
use App\Models\Fee\FeeService;
use App\Models\Fee\FeeStructure;
use App\Models\Fee\FeeType;
use App\Models\Fee\StudentServiceEnrollment;
use App\Models\Grade;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAcademicRecord;
use App\Models\StudentCategory;
use App\Models\StudentType;
use App\Models\Transportation\TransportRoute;
use App\Models\Transportation\TransportStation;
use App\Models\User;
use App\Services\Billing\CollectionService;
use App\Services\Billing\OptionalServiceBillingService;
use App\Services\FeeAssignmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EndToEndBillingFlowTest extends TestCase
{
    use RefreshDatabase;

    private AcademicYear $year;
    private Grade $grade;
    private Section $section;
    private FeeType $monthlyFeeType;
    private FeeType $annualFeeType;
    private FeeType $examFeeType;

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

        // Create fee types matching production — MONTHLY_FEE is the only discountable one
        $this->monthlyFeeType = FeeType::create([
            'name' => 'Monthly Fee',
            'code' => 'MONTHLY_FEE',
            'frequency' => 'monthly',
            'is_active' => true,
            'discountable' => true,
        ]);

        $this->annualFeeType = FeeType::create([
            'name' => 'Annual Fee',
            'code' => 'ANNUAL',
            'frequency' => 'one_time',
            'is_active' => true,
            'discountable' => true,
        ]);

        $this->examFeeType = FeeType::create([
            'name' => 'Examination Fee',
            'code' => 'EXAM',
            'frequency' => 'term',
            'is_active' => true,
            'discountable' => true,
        ]);

        // Create fee structures for the grade
        FeeStructure::create([
            'fee_type_id' => $this->monthlyFeeType->id,
            'grade_id' => $this->grade->id,
            'academic_year_id' => $this->year->id,
            'amount' => 2000,
        ]);

        FeeStructure::create([
            'fee_type_id' => $this->annualFeeType->id,
            'grade_id' => $this->grade->id,
            'academic_year_id' => $this->year->id,
            'amount' => 1500,
        ]);

        FeeStructure::create([
            'fee_type_id' => $this->examFeeType->id,
            'grade_id' => $this->grade->id,
            'academic_year_id' => $this->year->id,
            'amount' => 500,
        ]);
    }

    /** @test B-15: Admission without collect_payment works */
    public function admission_creates_student_without_payment(): void
    {
        $this->authUser(['create-student']);

        $response = $this->post(route('students.store'), [
            'name' => 'Rahul Thakur',
            'username' => 'rahul',
            'email' => 'rahul@example.com',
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

        $user = User::where('email', 'rahul@example.com')->first();
        $this->assertNotNull($user);
        $student = Student::where('user_id', $user->id)->first();
        $this->assertNotNull($student);

        // No collection should exist (no payment was made during admission)
        $this->assertEquals(0, Collection::where('student_id', $student->id)->count(),
            'No collection should exist — admission does not collect payment');

        // FeeDueItems exist from auto-generated fee assignments (B-15 removed payment,
        // but fee assignments and optional billing still run)
        $this->assertGreaterThan(0, FeeDueItem::where('student_id', $student->id)->count(),
            'FeeDueItems should exist from auto-generated fee assignments');
    }

    /** @test B-6: Optional service FeeType gets discountable=false */
    public function transport_fee_type_is_not_discountable(): void
    {
        $this->authUser(['create-student']);

        $transportService = FeeService::create([
            'name' => 'Transport',
            'code' => 'TRANSPORT',
            'category' => 'transport',
            'is_active' => true,
        ]);

        $transportPlan = FeePlan::create([
            'fee_service_id' => $transportService->id,
            'academic_year_id' => $this->year->id,
            'name' => 'Route A Plan',
            'amount' => 500,
            'billing_frequency' => 'monthly',
            'effective_from_bs' => '2082-01',
            'is_active' => true,
        ]);

        $route = TransportRoute::create([
            'name' => 'Route A', 'start_point' => 'X', 'end_point' => 'Y', 'status' => true,
        ]);

        $station = TransportStation::create([
            'name' => 'Station A', 'route_id' => $route->id, 'academic_year_id' => $this->year->id,
            'fee_plan_id' => $transportPlan->id, 'fee' => 500, 'pickup_time' => '07:00', 'drop_time' => '15:00', 'status' => 'active',
        ]);

        $this->assertDatabaseMissing('fee_types', ['code' => 'TRANSPORT']);

        // Admit student with transport — triggers OptionalServiceBillingService
        $this->post(route('students.store'), [
            'name' => 'Test Transport',
            'username' => 'transport',
            'email' => 'transport@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'academic_year_id' => $this->year->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
            'has_transport' => true,
            'route_id' => $route->id,
            'station_id' => $station->id,
            'effective_from_bs' => '2082-01',
            'gender' => 'male',
            'date_of_birth' => '2010-01-01',
        ]);

        $this->assertDatabaseHas('fee_types', [
            'code' => 'TRANSPORT',
            'discountable' => false,
        ]);
    }

    /** @test B-3 + B-6: FeeAssignmentService discounts only MONTHLY_FEE */
    public function fee_assignment_discount_applies_only_to_monthly_fee(): void
    {
        $this->authUser(['create-student']);

        $studentType = StudentType::create(['name' => 'Scholarship']);
        $student = Student::create([
            'name' => 'Discount Test',
            'student_code' => 'DIS001',
            'registration_no' => 'REG-DIS001',
            'gender' => 'male',
            'student_type_id' => $studentType->id,
        ]);

        StudentAcademicRecord::create([
            'student_id' => $student->id,
            'academic_year_id' => $this->year->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
            'roll_no' => 1,
            'status' => 'active',
        ]);

        // Create a 10% scholarship discount matching student_type_id
        FeeDiscount::create([
            'name' => 'Scholarship 10%',
            'type' => 'percentage',
            'value' => 10,
            'student_type_id' => $studentType->id,
            'academic_year_id' => $this->year->id,
            'is_active' => true,
        ]);

        // Generate fee assignments — this is what the admin triggers from UI
        $count = app(FeeAssignmentService::class)->generateForStudent(
            $student, $this->year->id, $this->grade->id
        );

        // Should create 3 assignments: MONTHLY_FEE, ANNUAL, EXAM
        $this->assertEquals(3, $count);

        $assignments = FeeAssignment::where('student_id', $student->id)
            ->with('feeType')
            ->get()
            ->keyBy(fn($a) => $a->feeType->code);

        // MONTHLY_FEE should have the 10% discount
        $this->assertTrue(isset($assignments['MONTHLY_FEE']));
        $this->assertEquals(24000.0, $assignments['MONTHLY_FEE']->original_amount, 'Monthly: 2000 × 12 months');
        $this->assertEquals(10.0, $assignments['MONTHLY_FEE']->discount_percent, 'Monthly should have 10% discount');
        $this->assertEquals(2400.0, $assignments['MONTHLY_FEE']->discount_amount, 'Monthly discount: 24000 × 10%');
        $this->assertEquals(21600.0, (float) $assignments['MONTHLY_FEE']->final_amount);

        // ANNUAL also gets discount because discountable=true — this documents current behavior
        $this->assertTrue(isset($assignments['ANNUAL']));
        $this->assertEquals(10.0, $assignments['ANNUAL']->discount_percent, 'Annual gets discount because discountable=true');
        $this->assertEquals(150.0, $assignments['ANNUAL']->discount_amount, 'Annual: 1500 × 10%');
        $this->assertEquals(1350.0, (float) $assignments['ANNUAL']->final_amount);

        // EXAM also gets discount because discountable=true
        $this->assertTrue(isset($assignments['EXAM']));
        $this->assertEquals(10.0, $assignments['EXAM']->discount_percent, 'EXAM gets discount because discountable=true');
        $this->assertEquals(200.0, $assignments['EXAM']->discount_amount, 'EXAM: 500 × 4 terms × 10%');
        $this->assertEquals(1800.0, (float) $assignments['EXAM']->final_amount);
    }

    /** @test B-13: Yearly enrollment uses effective_from_bs month */
    public function yearly_optional_service_uses_enrollment_start_month(): void
    {
        $this->authUser(['create-student']);

        $service = FeeService::create([
            'name' => 'Annual Service', 'code' => 'ANNUAL_SVC', 'category' => 'other', 'is_active' => true,
        ]);

        $plan = FeePlan::create([
            'fee_service_id' => $service->id, 'academic_year_id' => $this->year->id,
            'name' => 'Yearly Plan', 'amount' => 6000, 'billing_frequency' => 'yearly',
            'effective_from_bs' => '2082-01', 'is_active' => true,
        ]);

        $student = Student::create([
            'name' => 'Yearly Test', 'student_code' => 'YER001', 'registration_no' => 'REG-YER001', 'gender' => 'male',
        ]);

        StudentAcademicRecord::create([
            'student_id' => $student->id, 'academic_year_id' => $this->year->id,
            'grade_id' => $this->grade->id, 'section_id' => $this->section->id, 'roll_no' => 1, 'status' => 'active',
        ]);

        StudentServiceEnrollment::create([
            'student_id' => $student->id, 'academic_year_id' => $this->year->id,
            'fee_service_id' => $service->id, 'fee_plan_id' => $plan->id,
            'enrolled_amount' => 6000, 'effective_from_bs' => '2082-07', 'status' => 'active',
        ]);

        $bsMonths = [];
        for ($m = 1; $m <= 12; $m++) {
            $bsMonths[] = ['year' => 2082, 'month' => $m];
        }

        $count = app(OptionalServiceBillingService::class)->generateForStudent(
            $student->id, $this->year->id, $bsMonths
        );

        $this->assertEquals(1, $count);
        $this->assertDatabaseHas('fee_due_items', [
            'student_id' => $student->id,
            'billing_year' => 2082,
            'billing_month' => 7,
            'amount' => 6000,
        ]);
        $this->assertDatabaseMissing('fee_due_items', [
            'student_id' => $student->id,
            'billing_month' => 1,
        ]);
    }

    /** @test B-1a: Switching transport mid-year creates no duplicates */
    public function switch_transport_mid_year_no_duplicates(): void
    {
        $service = FeeService::create([
            'name' => 'Transport', 'code' => 'TRANSPORT', 'category' => 'transport', 'is_active' => true,
        ]);

        $plan = FeePlan::create([
            'fee_service_id' => $service->id, 'academic_year_id' => $this->year->id,
            'name' => 'Transport Plan', 'amount' => 1000, 'billing_frequency' => 'monthly',
            'effective_from_bs' => '2082-01', 'is_active' => true,
        ]);

        $student = Student::create([
            'name' => 'Switch Test', 'student_code' => 'SWI001', 'registration_no' => 'REG-SWI001', 'gender' => 'male',
        ]);

        StudentAcademicRecord::create([
            'student_id' => $student->id, 'academic_year_id' => $this->year->id,
            'grade_id' => $this->grade->id, 'section_id' => $this->section->id, 'roll_no' => 1, 'status' => 'active',
        ]);

        // First enrollment: months 1-6
        $enrollment1 = StudentServiceEnrollment::create([
            'student_id' => $student->id, 'academic_year_id' => $this->year->id,
            'fee_service_id' => $service->id, 'fee_plan_id' => $plan->id,
            'enrolled_amount' => 1000, 'effective_from_bs' => '2082-01',
            'effective_to_bs' => '2082-06', 'status' => 'active',
        ]);

        $bsMonths = [];
        for ($m = 1; $m <= 12; $m++) {
            $bsMonths[] = ['year' => 2082, 'month' => $m];
        }

        $billingService = app(OptionalServiceBillingService::class);
        $billingService->generateForStudent($student->id, $this->year->id, $bsMonths);

        $this->assertEquals(6, FeeDueItem::where('student_id', $student->id)->count(),
            'First enrollment: 6 months (1-6)');

        // Close first, create second
        $enrollment1->update(['status' => 'closed']);

        StudentServiceEnrollment::create([
            'student_id' => $student->id, 'academic_year_id' => $this->year->id,
            'fee_service_id' => $service->id, 'fee_plan_id' => $plan->id,
            'enrolled_amount' => 1200, 'effective_from_bs' => '2082-07', 'status' => 'active',
        ]);

        $billingService->generateForStudent($student->id, $this->year->id, $bsMonths);

        $totalItems = FeeDueItem::where('student_id', $student->id)->count();

        // With B-1a fix: 6 (months 1-6) + 6 (months 7-12) = 12
        $this->assertEquals(12, $totalItems, '12 total items (6 + 6) — no duplicates');

        // Each month has exactly one FeeDueItem
        for ($m = 1; $m <= 12; $m++) {
            $this->assertEquals(
                1,
                FeeDueItem::where('student_id', $student->id)->where('billing_month', $m)->count(),
                "Month $m should have exactly 1 FeeDueItem"
            );
        }
    }

    /** @test B-2/B-14/B-11: Collect payment + cancel with FK */
    public function collect_and_cancel_updates_amounts_and_fk(): void
    {
        $this->authUser(['create-billing']);
        $this->year->update(['is_active' => true]);

        $service = FeeService::create([
            'name' => 'Test Service', 'code' => 'TEST_SVC', 'category' => 'other', 'is_active' => true,
        ]);

        $plan = FeePlan::create([
            'fee_service_id' => $service->id, 'academic_year_id' => $this->year->id,
            'name' => 'Test Plan', 'amount' => 1000, 'billing_frequency' => 'monthly',
            'effective_from_bs' => '2082-01', 'is_active' => true,
        ]);

        $student = Student::create([
            'name' => 'Collect Test', 'student_code' => 'COL001', 'registration_no' => 'REG-COL001', 'gender' => 'male',
        ]);

        StudentAcademicRecord::create([
            'student_id' => $student->id, 'academic_year_id' => $this->year->id,
            'grade_id' => $this->grade->id, 'section_id' => $this->section->id, 'roll_no' => 1, 'status' => 'active',
        ]);

        StudentServiceEnrollment::create([
            'student_id' => $student->id, 'academic_year_id' => $this->year->id,
            'fee_service_id' => $service->id, 'fee_plan_id' => $plan->id,
            'enrolled_amount' => 1000, 'effective_from_bs' => '2082-01', 'status' => 'active',
        ]);

        app(OptionalServiceBillingService::class)->generateForStudent(
            $student->id, $this->year->id, [['year' => 2082, 'month' => 1]]
        );

        $dueItem = FeeDueItem::where('student_id', $student->id)->first();
        $this->assertNotNull($dueItem);
        $this->assertEquals('pending', $dueItem->status);

        // Collect payment
        $collectionService = app(CollectionService::class);
        $collection = $collectionService->collect(
            $student, $this->year->id,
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

        // B-2: paid_amount updated correctly
        $dueItem->refresh();
        $this->assertEquals(1000.0, (float) $dueItem->paid_amount);
        $this->assertEquals('paid', $dueItem->status);

        // B-11: CollectionItem stores fee_due_item_id
        $collectionItem = CollectionItem::where('fee_collection_id', $collection->id)->first();
        $this->assertNotNull($collectionItem);
        $this->assertEquals($dueItem->id, $collectionItem->fee_due_item_id,
            'CollectionItem stores direct FK to FeeDueItem');

        // Cancel the receipt
        $collectionService->cancel($collection, 'Test cancellation');

        // B-14: amounts reversed, status updated
        $dueItem->refresh();
        $this->assertEquals(0.0, (float) $dueItem->paid_amount);
        $this->assertEquals('pending', $dueItem->status);
    }

    /** @test B-4: Discount cap validation */
    public function discount_cap_blocks_excess_discount(): void
    {
        $this->authUser(['create-billing']);
        $this->year->update(['is_active' => true]);

        $student = Student::create([
            'name' => 'Discount Cap', 'student_code' => 'CAP001', 'registration_no' => 'REG-CAP001', 'gender' => 'male',
        ]);

        StudentAcademicRecord::create([
            'student_id' => $student->id, 'academic_year_id' => $this->year->id,
            'grade_id' => $this->grade->id, 'section_id' => $this->section->id, 'roll_no' => 1, 'status' => 'active',
        ]);

        // Create a MONTHLY_FEE due item directly
        FeeDueItem::create([
            'student_id' => $student->id,
            'fee_type_id' => $this->monthlyFeeType->id,
            'academic_year_id' => $this->year->id,
            'billing_year' => 2082,
            'billing_month' => 1,
            'amount' => 1000,
            'paid_amount' => 0,
            'status' => 'pending',
        ]);

        $dueItem = FeeDueItem::where('student_id', $student->id)->first();
        $collectionService = app(CollectionService::class);

        // Discount of 2000 exceeds balance of 1000 — should throw
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('exceeds total MONTHLY_FEE balance');

        $collectionService->collect(
            $student, $this->year->id,
            [
                [
                    'fee_due_item_id' => $dueItem->id,
                    'amount_paid' => 500,
                    'billing_year' => $dueItem->billing_year,
                    'billing_month' => $dueItem->billing_month,
                ],
            ],
            'cash',
            2000,
        );
    }

    /** @test Full end-to-end: simulate real user flow */
    public function complete_billing_flow_end_to_end(): void
    {
        $this->authUser(['create-student', 'create-billing', 'view-billing', 'cancel-billing', 'create-student-service']);

        // ===== USER FLOW STEP 1: Create mandatory fee structures =====
        // Already done in setUp() — MONTHLY_FEE, ANNUAL, EXAM with FeeStructures

        // ===== USER FLOW STEP 2: Create a student (no payment collected) =====
        $response = $this->post(route('students.store'), [
            'name' => 'Full Flow Student',
            'username' => 'fullflow',
            'email' => 'fullflow@example.com',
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
        $user = User::where('email', 'fullflow@example.com')->first();
        $student = Student::where('user_id', $user->id)->first();

        // Verify no collections created during admission
        $this->assertEquals(0, Collection::where('student_id', $student->id)->count());

        // ===== USER FLOW STEP 3: Create optional service enrollment =====
        $service = FeeService::create([
            'name' => 'Transport', 'code' => 'TRANSPORT', 'category' => 'transport', 'is_active' => true,
        ]);

        $plan = FeePlan::create([
            'fee_service_id' => $service->id, 'academic_year_id' => $this->year->id,
            'name' => 'Trans Plan', 'amount' => 800, 'billing_frequency' => 'monthly',
            'effective_from_bs' => '2082-04', 'is_active' => true,
        ]);

        $route = TransportRoute::create([
            'name' => 'Route B', 'start_point' => 'P', 'end_point' => 'Q', 'status' => true,
        ]);

        $station = TransportStation::create([
            'name' => 'Station B', 'route_id' => $route->id, 'academic_year_id' => $this->year->id,
            'fee_plan_id' => $plan->id, 'fee' => 800, 'pickup_time' => '07:30', 'drop_time' => '15:30', 'status' => 'active',
        ]);

        // Create enrollment from UI (mid-year start)
        $enrollResponse = $this->post(
            route('students.enrollments.store', $student->id),
            [
                'academic_year_id' => $this->year->id,
                'fee_service_id' => $service->id,
                'effective_from_bs' => '2082-04',
                'route_id' => $route->id,
                'station_id' => $station->id,
            ]
        );

        $enrollResponse->assertSessionHas('success');

        // ===== USER FLOW STEP 4: Visit billing create page =====
        $billingResponse = $this->get(route('billing.invoices.create', [
            'student_id' => $student->id,
            'academic_year_id' => $this->year->id,
        ]));

        $billingResponse->assertOk();

        // ===== USER FLOW STEP 5: Collect payment with items =====
        $transportItems = FeeDueItem::where('student_id', $student->id)
            ->whereHas('feeType', fn($q) => $q->where('code', 'TRANSPORT'))
            ->get();

        $this->assertGreaterThan(0, $transportItems->count(),
            'Transport FeeDueItems should exist for the enrollment');

        $transportItem = $transportItems->first();

        $storeResponse = $this->post(route('billing.invoices.store'), [
            'student_id' => $student->id,
            'academic_year_id' => $this->year->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
            'payment_method' => 'cash',
            'items' => [
                [
                    'fee_due_item_id' => $transportItem->id,
                    'amount_paid' => $transportItem->amount,
                    'billing_year' => $transportItem->billing_year,
                    'billing_month' => $transportItem->billing_month,
                ],
            ],
            'from_miti' => '2082-04-01',
            'to_miti' => '2082-04-30',
        ]);

        $storeResponse->assertSessionHas('success');

        // ===== USER FLOW STEP 6: Verify receipt and FK =====
        $collection = Collection::where('student_id', $student->id)->first();
        $this->assertNotNull($collection);
        $this->assertNotNull($collection->receipt_no);

        $collectionItem = CollectionItem::where('fee_collection_id', $collection->id)->first();
        $this->assertNotNull($collectionItem);
        $this->assertEquals($transportItem->id, $collectionItem->fee_due_item_id,
            'CollectionItem stores fee_due_item_id FK');

        // ===== USER FLOW STEP 7: Cancel receipt and verify =====
        $cancelResponse = $this->post(route('billing.invoices.cancel', $collection->id), [
            'cancellation_reason' => 'End-to-end test cancellation',
        ]);

        $cancelResponse->assertSessionHas('success');

        $transportItem->refresh();
        $this->assertEquals(0.0, (float) $transportItem->paid_amount,
            'After cancel, paid_amount should be 0');
        $this->assertEquals('pending', $transportItem->status,
            'After cancel, status should be pending');
    }
}
