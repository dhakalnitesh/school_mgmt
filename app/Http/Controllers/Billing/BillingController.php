<?php

namespace App\Http\Controllers\Billing;

use Anuzpandey\LaravelNepaliDate\LaravelNepaliDate;
use App\Http\Controllers\Controller;
use App\Http\Requests\Billing\BillingStoreRequest;
use App\Models\AcademicYear;
use App\Models\Billing\Collection;
use App\Models\Fee\FeeAssignment;
use App\Models\Fee\FeeDueItem;
use App\Models\Grade;
use App\Models\Student;
use App\Models\StudentAcademicRecord;
use App\Services\Billing\CollectionService;
use App\Services\Billing\OptionalServiceBillingService;
use App\Services\FeeAssignmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class BillingController extends Controller
{
    private const BS_MONTHS = ['Baisakh', 'Jestha', 'Ashad', 'Shrawan', 'Bhadra', 'Ashwin', 'Kartik', 'Mangsir', 'Poush', 'Magh', 'Falgun', 'Chaitra'];

    public function __construct(
        private readonly CollectionService $collectionService,
        private readonly FeeAssignmentService $feeAssignmentService,
    ) {}

    public function create()
    {
        $activeYear = AcademicYear::where('is_active', true)->first();

        $grades = Grade::with('academicYears', 'sections')->orderBy('name')->get();

        $enrollments = StudentAcademicRecord::with([
            'student:id,name,student_code',
            'grade:id,name',
            'section:id,name',
        ])
            ->where('academic_year_id', $activeYear?->id)
            ->whereHas('student')
            ->get()
            ->map(fn($rec) => [
                'id' => $rec->student_id,
                'name' => $rec->student->name,
                'student_code' => $rec->student->student_code,
                'grade_id' => $rec->grade_id,
                'section_id' => $rec->section_id,
                'grade_name' => $rec->grade?->name,
                'section_name' => $rec->section?->name,
                'academic_year_id' => $rec->academic_year_id,
            ]);

        $currentBsDate = LaravelNepaliDate::from(now()->toDateString())->toNepaliDate();
        $bsParts = explode('-', $currentBsDate);

        return Inertia::render('Billing/StudentBilling/Create', [
            'academicYears' => AcademicYear::orderByDesc('name')->get(),
            'grades' => $grades,
            'enrollments' => $enrollments,
            'academicYearId' => $activeYear?->id,
            'nextReceiptNo' => $this->collectionService->generateReceiptNo(),
            'currentBsYear' => (int) ($bsParts[0] ?? now()->year),
            'currentBsMonth' => (int) ($bsParts[1] ?? 1),
        ]);
    }

    public function store(BillingStoreRequest $request)
    {
        $validated = $request->validated();
        $student = Student::findOrFail($validated['student_id']);

        $academicYear = AcademicYear::findOrFail($validated['academic_year_id']);

        // Ensure due items exist
        $hasDueItems = FeeDueItem::where('student_id', $student->id)
            ->where('academic_year_id', $academicYear->id)
            ->exists();

        if (!$hasDueItems) {
            $this->feeAssignmentService->generateForStudent(
                $student,
                $academicYear->id,
                $validated['grade_id']
            );
        }

        // Always generate optional service fee items (idempotent via dueItemsExist)
        $bsMonths = $this->getBsMonths($academicYear->start_miti, $academicYear->end_miti);
        app(OptionalServiceBillingService::class)->generateForStudent(
            $student->id, $academicYear->id, $bsMonths
        );

        $items = [];
        foreach ($validated['items'] as $item) {
            $feeDueItemId = $item['fee_due_item_id'] ?? null;

            if (!$feeDueItemId) {
                // Fallback for items without direct due_item_id (legacy support)
                // Try to find by assignment + billing_year + billing_month
                $feeDueItem = FeeDueItem::where('fee_assignment_id', $item['fee_assignment_id'])
                    ->where('billing_year', $item['billing_year'])
                    ->where('billing_month', $item['billing_month'])
                    ->first();

                if (!$feeDueItem) continue;
                $feeDueItemId = $feeDueItem->id;
            }

            $feeDueItem = FeeDueItem::with('feeType')->find($feeDueItemId);
            if (!$feeDueItem) continue;

            $amountPaid = (float) $item['amount_paid'];
            $remainingBalance = round($feeDueItem->amount - $feeDueItem->paid_amount, 2);

            // Prevent overpaying a single due item
            $amountPaid = min($amountPaid, $remainingBalance);
            if ($amountPaid <= 0) continue;

            $isPrevDue = !empty($item['is_prev_due']);

            $items[] = [
                'fee_due_item_id' => $feeDueItem->id,
                'fee_assignment_id' => $feeDueItem->fee_assignment_id,
                'billing_year' => $feeDueItem->billing_year,
                'billing_month' => $feeDueItem->billing_month,
                'amount_paid' => $amountPaid,
            ];
        }

        $pervDueAmt = (float) ($validated['perv_due_amt'] ?? 0);
        $discountAmount = (float) ($validated['discount_amount'] ?? 0);
        $discountReason = $validated['discount_reason'] ?? '';

        if (empty($items) && $pervDueAmt <= 0) {
            return back()->withErrors(['items' => 'All selected items are already paid for this period.']);
        }

        $remarks = $validated['remarks'] ?? null;
        if ($discountAmount > 0 && $discountReason) {
            $discountNote = 'Discount (Rs. ' . number_format($discountAmount, 2) . '): ' . $discountReason . '.';
            $remarks = $remarks ? $discountNote . ' ' . $remarks : $discountNote;
        }

        try {
            $collection = $this->collectionService->collect(
                student: $student,
                academicYearId: $validated['academic_year_id'],
                items: $items,
                paymentMethod: $validated['payment_method'],
                discountAmount: $discountAmount,
                remarks: $remarks,
                fromMiti: $validated['from_miti'],
                toMiti: $validated['to_miti'],
                gradeId: $validated['grade_id'],
                sectionId: $validated['section_id'],
                pervDueAmt: $pervDueAmt,
                referenceNo: $validated['reference_no'] ?? null,
            );
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['discount_amount' => $e->getMessage()])->withInput();
        }

        return redirect()->route('billing.invoices.print', ['collection' => $collection->id, 'auto_print' => 1])
            ->with('success', 'Invoice #' . $collection->receipt_no . ' created successfully.');
    }

    public function cancel(Collection $collection, Request $request)
    {
        $validated = $request->validate([
            'cancellation_reason' => 'required|string',
            'refund_amount' => 'nullable|numeric|min:0',
        ]);

        $this->collectionService->cancel(
            $collection,
            $validated['cancellation_reason'],
            (float) ($validated['refund_amount'] ?? 0),
        );

        return redirect()->route('billing.invoices.print', $collection)
            ->with('success', 'Invoice cancelled successfully.');
    }

    public function index(Request $request)
    {
        $query = Collection::with([
            'student:id,name,student_code',
            'grade:id,name',
            'section:id,name',
            'collectedBy:id,name',
        ]);

        $showCancelled = $request->boolean('show_cancelled', false);
        if (!$showCancelled) {
            $query->whereNull('cancelled_at');
        }

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('receipt_no', 'like', "%{$request->search}%")
                    ->orWhereHas('student', fn($sq) => $sq->where('name', 'like', "%{$request->search}%"));
            });
        }

        if ($request->academic_year_id) {
            $query->where('academic_year_id', $request->academic_year_id);
        }

        if ($request->payment_method) {
            $query->where('payment_method', $request->payment_method);
        }

        if ($request->from_miti) {
            $query->where('from_miti', '>=', $request->from_miti);
        }

        if ($request->to_miti) {
            $query->where('to_miti', '<=', $request->to_miti);
        }

        $perPage = min($request->integer('per_page', 10), 100);

        return Inertia::render('Billing/StudentBilling/Index', [
            'invoices' => $query->latest()->paginate($perPage)->withQueryString(),
            'academicYears' => AcademicYear::orderBy('name')->get(),
            'filters' => $request->only(['search', 'academic_year_id', 'payment_method', 'per_page', 'from_miti', 'to_miti', 'show_cancelled']),
        ]);
    }

    public function studentFees(Request $request, Student $student)
    {
        $academicYearId = $request->get('academic_year_id')
            ?? AcademicYear::where('is_active', true)->first()?->id;

        if (!$academicYearId) {
            return response()->json(['due_items' => []]);
        }

        // Ensure due items exist for this student
        $hasAssignments = FeeAssignment::where('student_id', $student->id)
            ->where('academic_year_id', $academicYearId)
            ->exists();

        if (!$hasAssignments) {
            $enrollment = StudentAcademicRecord::where('student_id', $student->id)
                ->where('academic_year_id', $academicYearId)
                ->first();
            if ($enrollment) {
                $this->feeAssignmentService->generateForStudent(
                    $student,
                    $academicYearId,
                    $enrollment->grade_id
                );
            }
        }

        $hasDueItems = FeeDueItem::where('student_id', $student->id)
            ->where('academic_year_id', $academicYearId)
            ->exists();

        if (!$hasDueItems) {
            $this->feeAssignmentService->generateForStudent($student, $academicYearId);
        }

        // Always generate optional service fee items (transport, ECA, etc.)
        $academicYear = AcademicYear::find($academicYearId);
        if ($academicYear) {
            $bsMonths = $this->getBsMonths($academicYear->start_miti, $academicYear->end_miti);
            try {
                app(OptionalServiceBillingService::class)->generateForStudent(
                    $student->id, $academicYearId, $bsMonths
                );
            } catch (\Exception $e) {
                Log::error('Optional service billing generation failed', [
                    'student_id' => $student->id,
                    'academic_year_id' => $academicYearId,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $dueItems = FeeDueItem::with('feeType:id,name,code,frequency,tax_percent')
            ->where('student_id', $student->id)
            ->where('academic_year_id', $academicYearId)
            ->where(function ($q) {
                $q->whereNull('student_service_enrollment_id')
                  ->orWhereHas('studentServiceEnrollment', fn($q2) => $q2->where('status', 'active'));
            })
            ->get()
            ->map(fn($di) => [
                'id' => $di->id,
                'fee_type_id' => $di->fee_type_id,
                'fee_type_name' => $di->feeType?->name,
                'fee_type_code' => $di->feeType?->code,
                'frequency' => $di->feeType?->frequency,
                'fee_assignment_id' => $di->fee_assignment_id,
                'billing_year' => $di->billing_year,
                'billing_month' => $di->billing_month,
                'month_name' => self::BS_MONTHS[$di->billing_month - 1] ?? 'Unknown',
                'amount' => (float) $di->amount,
                'paid_amount' => (float) $di->paid_amount,
                'discount_amount' => (float) ($di->discount_amount ?? 0),
                'balance' => round((float) $di->amount - (float) $di->paid_amount - (float) ($di->discount_amount ?? 0), 2),
                'status' => $di->status,
                'tax_percent' => (float) ($di->feeType?->tax_percent ?? 0),
            ]);

        return response()->json(['due_items' => $dueItems]);
    }

    public function print(Collection $collection)
    {
        $collection->load([
            'student.academicRecords' => fn($q) => $q->with(['grade', 'section']),
            'student.parentDetail',
            'items',
            'collectedBy',
            'academicYear',
            'grade',
            'section',
        ]);

        // Parse billing period from collection
        $fromParts = $collection->from_miti ? explode('-', $collection->from_miti) : null;
        $toParts = $collection->to_miti ? explode('-', $collection->to_miti) : null;
        $fromYm = $fromParts ? ((int) ($fromParts[0] ?? 0) * 12 + (int) ($fromParts[1] ?? 1)) : 0;
        $toYm = $toParts ? ((int) ($toParts[0] ?? 0) * 12 + (int) ($toParts[1] ?? 1)) : 999999;

        // Build lookup of collection items by composite key for matching fee_due_items
        $collectionItemLookup = [];
        foreach ($collection->items as $item) {
            $key = ($item->fee_assignment_id ?? 'null') . '|' .
                   ($item->student_service_enrollment_id ?? 'null') . '|' .
                   $item->billing_year . '|' .
                   $item->billing_month;
            $collectionItemLookup[$key] = $item;
        }

        $allDueItems = FeeDueItem::with('feeType')
            ->where('student_id', $collection->student_id)
            ->where('academic_year_id', $collection->academic_year_id)
            ->get();

        $mergedItems = [];
        $totalFeeAmt = 0;
        $totalPreviouslyPaid = 0;

        foreach ($allDueItems as $dueItem) {
            $balance = round($dueItem->amount - $dueItem->paid_amount - ($dueItem->discount_amount ?? 0), 2);

            $key = ($dueItem->fee_assignment_id ?? 'null') . '|' .
                   ($dueItem->student_service_enrollment_id ?? 'null') . '|' .
                   $dueItem->billing_year . '|' .
                   $dueItem->billing_month;
            $colItem = $collectionItemLookup[$key] ?? null;
            $itemYm = $dueItem->billing_year * 12 + $dueItem->billing_month;
            $inBillingPeriod = $itemYm >= $fromYm && $itemYm <= $toYm;

            // Show item only if:
            //   (a) paid in this collection, OR
            //   (b) within billing period AND has remaining balance
            $showItem = $colItem || ($inBillingPeriod && $balance > 0);
            if (!$showItem) continue;

            $monthName = self::BS_MONTHS[$dueItem->billing_month - 1] ?? '';
            $particularName = $dueItem->feeType?->name . ' (' . $monthName . ' ' . $dueItem->billing_year . ')';

            $paidInThisCollection = $colItem ? (float) $colItem->amount_paid : 0;
            // Use collection item's fee_amount (balance at time of collection) for items
            // in this collection; for unpaid items, use current balance
            $displayAmount = $colItem ? (float) $colItem->fee_amount : $balance;
            $totalFeeAmt += (float) $displayAmount;
            $totalPreviouslyPaid += (float) $dueItem->paid_amount - $paidInThisCollection;

            $mergedItems[] = [
                'particular_name' => $particularName,
                'fee_amount' => $displayAmount,
                'amount_paid_this' => $paidInThisCollection,
                'is_paid_in_this_collection' => $colItem ? true : false,
                'balance' => $balance,
                'is_fully_paid' => $balance <= 0,
            ];
        }

        $dueAmount = round($totalFeeAmt - $collection->total_paid, 2);

        return Inertia::render('Billing/StudentBilling/Receipt', [
            'collection' => $collection,
            'allItems' => $mergedItems,
            'totalFeeAmt' => $totalFeeAmt,
            'totalPreviouslyPaid' => $totalPreviouslyPaid,
            'dueAmountTotal' => max($dueAmount, 0),
        ]);
    }

    private function getBsMonths(string $fromMiti, string $toMiti): array
    {
        $fromParts = explode('-', $fromMiti);
        $toParts = explode('-', $toMiti);

        $fromYear = (int) ($fromParts[0] ?? 0);
        $fromMonth = (int) ($fromParts[1] ?? 0);
        $toYear = (int) ($toParts[0] ?? 0);
        $toMonth = (int) ($toParts[1] ?? 0);

        $months = [];
        $y = $fromYear;
        $m = $fromMonth;

        while ($y < $toYear || ($y === $toYear && $m <= $toMonth)) {
            $months[] = ['year' => $y, 'month' => $m];
            $m++;
            if ($m > 12) {
                $m = 1;
                $y++;
            }
        }

        return $months;
    }
}
