<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Billing\Collection;
use App\Models\Grade;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingIndexFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private AcademicYear $academicYear;
    private Grade $grade;
    private Section $section;
    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->authUser(['view-billing']);

        $this->academicYear = AcademicYear::create([
            'name' => '2082/2083',
            'start_date' => '2025-04-14',
            'end_date' => '2026-04-13',
            'start_miti' => '2082-01-01',
            'end_miti' => '2082-12-01',
            'is_active' => true,
        ]);

        $this->grade = Grade::create(['name' => 'Grade 1', 'code' => '1']);
        $this->section = Section::create(['name' => 'A']);

        $this->student = Student::create([
            'name' => 'Test Student',
            'student_code' => 'STU001',
            'registration_no' => 'REG001',
            'gender' => 'male',
        ]);
    }

    private function createCollection(array $overrides = []): Collection
    {
        $defaults = [
            'student_id' => $this->student->id,
            'academic_year_id' => $this->academicYear->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
            'receipt_no' => 'RCP-' . now()->format('Ymd') . '-' . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT),
            'from_miti' => '2082-01-01',
            'to_miti' => '2082-01-01',
            'payment_date_ad' => '2026-01-15',
            'payment_date_bs' => '2082-01-15',
            'payment_method' => 'cash',
            'total_paid' => 1000,
            'total_amt' => 1000,
            'payment_amt' => 1000,
            'net_amount' => 1000,
            'due_amount' => 0,
            'collected_by' => $this->user->id,
        ];

        return Collection::create(array_merge($defaults, $overrides));
    }

    public function test_index_returns_only_non_cancelled_by_default(): void
    {
        $active = $this->createCollection(['receipt_no' => 'RCP-ACTIVE-001']);
        $cancelled = $this->createCollection([
            'receipt_no' => 'RCP-CANCELLED-001',
            'cancelled_at' => now(),
            'cancellation_reason' => 'Test',
            'cancelled_by' => $this->user->id,
        ]);

        $response = $this->get(route('billing.invoices.index'));

        $response->assertInertia(function ($page) {
            $invoices = $page->toArray()['props']['invoices']['data'] ?? [];
            $receiptNos = array_column($invoices, 'receipt_no');
            $this->assertContains('RCP-ACTIVE-001', $receiptNos);
            $this->assertNotContains('RCP-CANCELLED-001', $receiptNos);
        });
    }

    public function test_index_shows_cancelled_when_filter_set(): void
    {
        $active = $this->createCollection(['receipt_no' => 'RCP-ACTIVE-002']);
        $cancelled = $this->createCollection([
            'receipt_no' => 'RCP-CANCELLED-002',
            'cancelled_at' => now(),
            'cancellation_reason' => 'Test',
            'cancelled_by' => $this->user->id,
        ]);

        $response = $this->get(route('billing.invoices.index', ['show_cancelled' => 'true']));

        $response->assertInertia(function ($page) {
            $invoices = $page->toArray()['props']['invoices']['data'] ?? [];
            $receiptNos = array_column($invoices, 'receipt_no');
            $this->assertContains('RCP-ACTIVE-002', $receiptNos);
            $this->assertContains('RCP-CANCELLED-002', $receiptNos);
        });
    }

    public function test_index_filters_by_from_miti(): void
    {
        $earlier = $this->createCollection([
            'receipt_no' => 'RCP-EARLY-001',
            'from_miti' => '2082-01-01',
            'to_miti' => '2082-01-01',
        ]);
        $later = $this->createCollection([
            'receipt_no' => 'RCP-LATE-001',
            'from_miti' => '2082-06-01',
            'to_miti' => '2082-06-01',
        ]);

        $response = $this->get(route('billing.invoices.index', ['from_miti' => '2082-05-01']));

        $response->assertInertia(function ($page) {
            $invoices = $page->toArray()['props']['invoices']['data'] ?? [];
            $receiptNos = array_column($invoices, 'receipt_no');
            $this->assertNotContains('RCP-EARLY-001', $receiptNos);
            $this->assertContains('RCP-LATE-001', $receiptNos);
        });
    }

    public function test_index_filters_by_to_miti(): void
    {
        $earlier = $this->createCollection([
            'receipt_no' => 'RCP-EARLY-002',
            'from_miti' => '2082-02-01',
            'to_miti' => '2082-02-01',
        ]);
        $later = $this->createCollection([
            'receipt_no' => 'RCP-LATE-002',
            'from_miti' => '2082-08-01',
            'to_miti' => '2082-08-01',
        ]);

        $response = $this->get(route('billing.invoices.index', ['to_miti' => '2082-05-01']));

        $response->assertInertia(function ($page) {
            $invoices = $page->toArray()['props']['invoices']['data'] ?? [];
            $receiptNos = array_column($invoices, 'receipt_no');
            $this->assertContains('RCP-EARLY-002', $receiptNos);
            $this->assertNotContains('RCP-LATE-002', $receiptNos);
        });
    }
}
