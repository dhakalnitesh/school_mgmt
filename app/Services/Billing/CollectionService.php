<?php

namespace App\Services\Billing;

use Anuzpandey\LaravelNepaliDate\LaravelNepaliDate;
use App\Models\AcademicYear;
use App\Models\Billing\Collection;
use App\Models\Billing\CollectionItem;
use App\Models\Fee\FeeAssignment;
use App\Models\Fee\FeeDueItem;
use App\Models\Fee\FeeType;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

class CollectionService
{
    private const BS_MONTHS = ['Baisakh', 'Jestha', 'Ashad', 'Shrawan', 'Bhadra', 'Ashwin', 'Kartik', 'Mangsir', 'Poush', 'Magh', 'Falgun', 'Chaitra'];

    public function getPendingFees(Student $student): array
    {
        $activeYear = AcademicYear::where('is_active', true)->first();
        if (!$activeYear) return [];

        return FeeDueItem::with('feeType')
            ->where('student_id', $student->id)
            ->where('academic_year_id', $activeYear->id)
            ->whereIn('status', ['pending', 'partial'])
            ->whereRaw('amount > (paid_amount + discount_amount)')
            ->where(function ($q) {
                $q->whereNull('student_service_enrollment_id')
                  ->orWhereHas('studentServiceEnrollment', fn($q2) => $q2->where('status', 'active'));
            })
            ->get()
            ->map(function ($item) {
                $item->balance = round($item->amount - $item->paid_amount - ($item->discount_amount ?? 0), 2);
                return $item;
            })
            ->toArray();
    }

    public function getPreviousDue(Student $student): array
    {
        $activeYear = AcademicYear::where('is_active', true)->first();
        if (!$activeYear) return ['total' => 0, 'items' => []];

        $dueItems = FeeDueItem::with('feeType')
            ->where('student_id', $student->id)
            ->where('academic_year_id', $activeYear->id)
            ->whereIn('status', ['pending', 'partial'])
            ->whereRaw('amount > (paid_amount + discount_amount)')
            ->where(function ($q) {
                $q->whereNull('student_service_enrollment_id')
                  ->orWhereHas('studentServiceEnrollment', fn($q2) => $q2->where('status', 'active'));
            })
            ->get()
            ->map(function ($item) {
                $balance = round($item->amount - $item->paid_amount - ($item->discount_amount ?? 0), 2);
                return [
                    'fee_type_id' => $item->fee_type_id,
                    'fee_type_name' => $item->feeType?->name,
                    'frequency' => $item->feeType?->frequency,
                    'fee_assignment_id' => $item->fee_assignment_id,
                    'fee_due_item_id' => $item->id,
                    'year' => $item->billing_year,
                    'month' => $item->billing_month,
                    'month_name' => self::BS_MONTHS[$item->billing_month - 1] ?? 'Unknown',
                    'monthly_rate' => $item->amount,
                    'paid' => $item->paid_amount,
                    'discount_amount' => (float) ($item->discount_amount ?? 0),
                    'amount' => $balance,
                ];
            })
            ->values()
            ->toArray();

        $total = array_sum(array_column($dueItems, 'amount'));

        return [
            'total' => round($total, 2),
            'items' => $dueItems,
        ];
    }

    public function collect(
        Student $student,
        int $academicYearId,
        array $items,
        string $paymentMethod,
        float $discountAmount = 0,
        ?string $remarks = null,
        ?string $fromMiti = null,
        ?string $toMiti = null,
        ?int $gradeId = null,
        ?int $sectionId = null,
        float $pervDueAmt = 0,
        ?string $referenceNo = null,
    ): Collection {
        return DB::transaction(function () use (
            $student, $academicYearId, $items, $paymentMethod, $discountAmount, $remarks,
            $fromMiti, $toMiti, $gradeId, $sectionId, $pervDueAmt, $referenceNo,
        ) {
            // Validate discount doesn't exceed MONTHLY_FEE total balance
            if ($discountAmount > 0) {
                $monthlyFeeType = $this->getMonthlyFeeType();
                if ($monthlyFeeType) {
                    $monthlyTotal = 0;
                    foreach ($items as $item) {
                        $dueItem = FeeDueItem::find($item['fee_due_item_id']);
                        if ($dueItem && $dueItem->fee_type_id === $monthlyFeeType->id) {
                            $monthlyTotal += max($dueItem->amount - $dueItem->paid_amount - $dueItem->discount_amount, 0);
                        }
                    }
                    if ($discountAmount > round($monthlyTotal, 2)) {
                        throw new \InvalidArgumentException(
                            'Discount amount (Rs. ' . number_format($discountAmount, 2) . ') exceeds total MONTHLY_FEE balance (Rs. ' . number_format($monthlyTotal, 2) . ').'
                        );
                    }
                }
            }

            $itemTotal = collect($items)->sum('amount_paid');
            $cashReceived = $itemTotal;

            $totalAmt = 0;
            $totalTaxAmt = 0;
            $detailItems = [];

            foreach ($items as $item) {
                $feeDueItem = FeeDueItem::with('feeType')->find($item['fee_due_item_id']);
                if (!$feeDueItem) continue;

                $assignment = $feeDueItem->feeAssignment;
                $feeType = $feeDueItem->feeType;
                $paidAmount = (float) $item['amount_paid'];
                $billingYear = (int) ($item['billing_year'] ?? $feeDueItem->billing_year);
                $billingMonth = (int) ($item['billing_month'] ?? $feeDueItem->billing_month);

                $billedFeeAmount = max($feeDueItem->amount - $feeDueItem->paid_amount - $feeDueItem->discount_amount, 0);
                $periodLabel = self::BS_MONTHS[$billingMonth - 1] ?? '';

                $particularName = $feeType
                    ? $feeType->name . ' (' . $periodLabel . ' ' . $billingYear . ')'
                    : 'Fee #' . $feeDueItem->fee_assignment_id;

                $itemTaxAmount = 0;
                $taxPercent = (float) ($feeDueItem->feeType?->tax_percent ?? 0);
                if ($taxPercent > 0) {
                    $itemTaxAmount = round($billedFeeAmount - ($billedFeeAmount / (1 + $taxPercent / 100)), 2);
                }

                $totalAmt += $billedFeeAmount;
                $totalTaxAmt += $itemTaxAmount;

                $detailItems[] = [
                    'fee_assignment_id' => $feeDueItem->fee_assignment_id,
                    'student_service_enrollment_id' => $feeDueItem->student_service_enrollment_id,
                    'fee_type_id' => $feeDueItem->fee_type_id,
                    'billing_year' => $billingYear,
                    'billing_month' => $billingMonth,
                    'particular_name' => $particularName,
                    'fee_amount' => $billedFeeAmount,
                    'tax_amount' => $itemTaxAmount,
                    'amount_paid' => $paidAmount,
                    'discount_amount' => 0,
                    'due_amount' => round($billedFeeAmount - $paidAmount, 2),
                    'due_clear' => round($paidAmount, 2) >= round($billedFeeAmount, 2),
                    'fee_clear' => round($paidAmount, 2) >= round($billedFeeAmount, 2),
                    '_fee_due_item_id' => $feeDueItem->id,
                ];
            }

            // Distribute discount to MONTHLY_FEE items only
            if ($discountAmount > 0) {
                $monthlyFeeType = $this->getMonthlyFeeType();
                if ($monthlyFeeType) {
                    $monthlyTypeId = $monthlyFeeType->id;
                    $monthlyItems = array_filter($detailItems, fn($d) => $d['fee_type_id'] === $monthlyTypeId);
                    $monthlyTotal = array_sum(array_column($monthlyItems, 'fee_amount'));

                    if ($monthlyTotal > 0) {
                        $monthlyItemIds = array_keys(array_filter($detailItems, fn($d) => $d['fee_type_id'] === $monthlyTypeId));
                        $lastMonthlyIdx = end($monthlyItemIds);
                        $distributed = 0;

                        foreach ($detailItems as $idx => $d) {
                            if ($d['fee_type_id'] !== $monthlyTypeId) continue;
                            $proportion = $d['fee_amount'] / $monthlyTotal;
                            $itemDiscount = ($idx === $lastMonthlyIdx)
                                ? round($discountAmount - $distributed, 2)
                                : round($discountAmount * $proportion, 2);
                            $distributed += $itemDiscount;

                            $detailItems[$idx]['discount_amount'] = $itemDiscount;
                            $detailItems[$idx]['due_amount'] = max(0, round($d['fee_amount'] - $d['amount_paid'] - $itemDiscount, 2));
                            $detailItems[$idx]['fee_clear'] = round($d['amount_paid'] + $itemDiscount, 2) >= round($d['fee_amount'], 2);
                            $detailItems[$idx]['due_clear'] = $detailItems[$idx]['fee_clear'];
                        }
                    }
                }
            }

            $totalEffectivePayments = $itemTotal;
            $netAmount = ($totalAmt + $pervDueAmt) - $discountAmount;
            $dueAmount = max(round($netAmount - $totalEffectivePayments, 2), 0);
            $isClear = $dueAmount == 0;

            $bsDate = $this->convertTodayToBs();
            $receiptNo = $this->generateReceiptNo();

            $collection = Collection::create([
                'student_id' => $student->id,
                'academic_year_id' => $academicYearId,
                'grade_id' => $gradeId,
                'section_id' => $sectionId,
                'receipt_no' => $receiptNo,
                'reference_no' => $referenceNo,
                'from_date' => $fromMiti ? $this->convertBsToAd($fromMiti) : null,
                'from_miti' => $fromMiti,
                'to_date' => $toMiti ? $this->convertBsToAd($toMiti) : null,
                'to_miti' => $toMiti,
                'payment_date_ad' => now()->toDateString(),
                'payment_date_bs' => $bsDate,
                'payment_method' => $paymentMethod,
                'total_paid' => $itemTotal,
                'total_amt' => $totalAmt,
                'payment_amt' => $cashReceived,
                'net_amount' => $netAmount,
                'due_amount' => $dueAmount,
                'is_due_clear' => $isClear,
                'is_bill_clear' => $isClear,
                'perv_due_amt' => $pervDueAmt,
                'discount_amount' => $discountAmount,
                'tax_amount' => round($totalTaxAmt, 2),
                'remarks' => $remarks,
                'collected_by' => auth()->id(),
                'billing_by' => auth()->user()?->name ?? auth()->id(),
            ]);

            foreach ($detailItems as $detail) {
                CollectionItem::create([
                    'fee_collection_id' => $collection->id,
                    'fee_assignment_id' => $detail['fee_assignment_id'],
                    'student_service_enrollment_id' => $detail['student_service_enrollment_id'],
                    'fee_due_item_id' => $detail['_fee_due_item_id'],
                    'billing_year' => $detail['billing_year'],
                    'billing_month' => $detail['billing_month'],
                    'particular_name' => $detail['particular_name'],
                    'fee_amount' => $detail['fee_amount'],
                    'tax_amount' => $detail['tax_amount'],
                    'amount_paid' => $detail['amount_paid'],
                    'discount_amount' => $detail['discount_amount'],
                    'due_amount' => $detail['due_amount'],
                    'due_clear' => $detail['due_clear'],
                    'fee_clear' => $detail['fee_clear'],
                ]);

                // Update fee_due_item
                $feeDueItem = FeeDueItem::find($detail['_fee_due_item_id']);
                if ($feeDueItem) {
                    $feeDueItem->increment('paid_amount', $detail['amount_paid']);
                    $feeDueItem->refresh();
                    if ($detail['discount_amount'] > 0) {
                        $feeDueItem->applyDiscount($detail['discount_amount']);
                    } else {
                        $feeDueItem->recalculateStatus();
                    }
                }

                // Update fee_assignment for backward compatibility
                if ($detail['fee_assignment_id']) {
                    $assignment = FeeAssignment::find($detail['fee_assignment_id']);
                    $assignment?->increment('paid_amount', $detail['amount_paid']);
                }
            }

            return $collection;
        });
    }

    public function cancel(Collection $collection, string $reason, ?float $refundAmount = null): void
    {
        if ($collection->isCancelled()) {
            throw new \RuntimeException('This receipt is already cancelled.');
        }

        $collection->load('items.feeAssignment');

        DB::transaction(function () use ($collection, $reason, $refundAmount) {
            $collection->update([
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
                'cancelled_by' => auth()->id(),
                'refund_amount' => $refundAmount ?? 0,
            ]);

            foreach ($collection->items as $item) {
                $feeDueItem = null;
                if ($item->fee_due_item_id) {
                    $feeDueItem = FeeDueItem::find($item->fee_due_item_id);
                } else {
                    // Legacy fallback for items without direct FK
                    $query = FeeDueItem::where('billing_year', $item->billing_year)
                        ->where('billing_month', $item->billing_month);

                    if ($item->fee_assignment_id && $item->student_service_enrollment_id) {
                        $query->where('fee_assignment_id', $item->fee_assignment_id)
                            ->where('student_service_enrollment_id', $item->student_service_enrollment_id);
                    } elseif ($item->fee_assignment_id) {
                        $query->where('fee_assignment_id', $item->fee_assignment_id)
                            ->whereNull('student_service_enrollment_id');
                    } elseif ($item->student_service_enrollment_id) {
                        $query->where('student_service_enrollment_id', $item->student_service_enrollment_id)
                            ->whereNull('fee_assignment_id');
                    } else {
                        continue;
                    }
                    $feeDueItem = $query->first();
                }
                if ($feeDueItem) {
                    $feeDueItem->decrement('paid_amount', $item->amount_paid);
                    $feeDueItem->refresh();
                    if ($item->discount_amount > 0) {
                        $feeDueItem->reverseDiscount($item->discount_amount);
                    } else {
                        $feeDueItem->recalculateStatus();
                    }
                }

                // Reverse fee_assignment for backward compatibility
                if ($item->feeAssignment) {
                    $item->feeAssignment->decrement('paid_amount', $item->amount_paid);
                }
            }

        });
    }

    public function generateReceiptNo(): string
    {
        $lastReceipt = Collection::whereDate('created_at', today())
            ->orderBy('id', 'desc')
            ->first();

        $seq = $lastReceipt
            ? ((int) substr($lastReceipt->receipt_no, -4)) + 1
            : 1;

        return 'RCP-' . now()->format('Ymd') . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    private function convertTodayToBs(): string
    {
        try {
            return LaravelNepaliDate::from(now()->toDateString())->toNepaliDate();
        } catch (\Exception $e) {
            return now()->toDateString();
        }
    }

    private function convertBsToAd(string $bsDate): ?string
    {
        try {
            return LaravelNepaliDate::from($bsDate)->toEnglishDate('Y-m-d', 'en');
        } catch (\Exception $e) {
            return null;
        }
    }

    private function getMonthlyFeeType(): ?FeeType
    {
        return FeeType::whereIn('code', ['MONTHLY', 'MONTHLY_FEE'])
            ->where('is_active', true)
            ->first();
    }
}
