<?php

namespace App\Services\Billing;

use App\Models\Fee\FeeDueItem;
use App\Models\Fee\FeePlan;
use App\Models\Fee\FeeService;
use App\Models\Fee\FeeType;
use App\Models\Fee\StudentServiceEnrollment;
use App\Models\Student;

class OptionalServiceBillingService
{
    public function generateForStudent(int $studentId, int $academicYearId, array $bsMonths): int
    {
        $enrollments = StudentServiceEnrollment::with('feePlan.feeService')
            ->where('student_id', $studentId)
            ->where('academic_year_id', $academicYearId)
            ->where('status', 'active')
            ->get();

        $count = 0;
        foreach ($enrollments as $enrollment) {
            $billingMonths = $this->getBillingMonths($enrollment, $bsMonths);
            foreach ($billingMonths as $month) {
                if ($this->dueItemsExist($studentId, $enrollment, $academicYearId, $month)) {
                    continue;
                }
                $amount = $this->resolveMonthlyAmount($enrollment, $month);
                $frequency = $enrollment->feePlan?->billing_frequency ?? 'monthly';
                $safeFrequency = in_array($frequency, ['monthly', 'yearly', 'one_time', 'term'], true)
                    ? $frequency
                    : 'monthly';
                $feeType = FeeType::firstOrCreate(
                    ['code' => $enrollment->feeService->code],
                    ['name' => $enrollment->feeService->name, 'frequency' => $safeFrequency, 'is_active' => true, 'discountable' => false]
                );
                FeeDueItem::create([
                    'student_id' => $studentId,
                    'fee_type_id' => $feeType->id,
                    'academic_year_id' => $academicYearId,
                    'student_service_enrollment_id' => $enrollment->id,
                    'billing_year' => $month['year'],
                    'billing_month' => $month['month'],
                    'amount' => $amount,
                    'paid_amount' => 0,
                    'discount_amount' => 0,
                    'status' => 'pending',
                ]);
                $count++;
            }
        }
        return $count;
    }

    private function getBillingMonths(StudentServiceEnrollment $enrollment, array $bsMonths): array
    {
        $frequency = $enrollment->feePlan?->billing_frequency ?? 'monthly';

        $inRange = array_values(
            array_filter($bsMonths, fn($m) => $this->isMonthInRange($m, $enrollment))
        );

        if (in_array($frequency, ['yearly', 'one_time'], true)) {
            if (empty($inRange)) {
                return [];
            }
            $parts = explode('-', $enrollment->effective_from_bs);
            $targetMonth = (int) ($parts[1] ?? 0);
            $targetYear = (int) ($parts[0] ?? 0);
            $matched = array_values(
                array_filter($inRange, fn($m) => $m['year'] === $targetYear && $m['month'] === $targetMonth)
            );
            if (!empty($matched)) {
                return [$matched[0]];
            }
            return [$inRange[0]];
        }

        if ($frequency === 'term') {
            return array_values(
                array_filter($inRange, fn($m) => in_array($m['month'], [3, 6, 9, 12], true))
            );
        }

        return $inRange;
    }

    // Method 5 â generateForAll(int $academicYearId, array $bsMonths): int
    // Same as above but load all active enrollments for the year (grouped or not). Call generateForStudent() for each student, or write the same loop inline. Return total count.
    public function generateForAll(int $academicYearId, array $bsMonths):int
    {
        $studentIds=StudentServiceEnrollment::where('academic_year_id',$academicYearId)
        ->where('status','active')
        ->distinct()
        ->pluck('student_id');
        $total=0;
        foreach($studentIds as $studentId)
            {
                $total+=$this->generateForStudent($studentId, $academicYearId, $bsMonths);
            }
            return $total;
            


    }

    public function isMonthInRange(array $month, StudentServiceEnrollment $enrollment): bool
    {
        // Logic: Build a YYYY-MM string from $month['year'] + $month['month']. Compare against $enrollment->effective_from_bs and $enrollment->effective_to_bs (if set). Return false if month is before effective_from_bs or after effective_to_bs.

        // if ($month < $enrollment->effective_from_bs || $enrollment->effective_from_bs > $enrollment->effective_to_bs || $month > $enrollment->effective_to_bs) {
        //     return false;
        // }
        // The below line convert the eg:2083-04 into string:YYYY-MM string. As this month and year was integer and we converted this into the string.
        $monthStr = sprintf('%d-%02d', $month['year'], $month['month']);
        // dd($monthStr);   
        if ($monthStr < $enrollment->effective_from_bs) {
            return false;
        }
        if ($enrollment->effective_to_bs && $monthStr > $enrollment->effective_to_bs) {
            return false;
        }
        return true;
    }
    // Method 2 dueItemExists(int $studentId, StudentServiceEnrollment $enrollment, int $academicYearId, array $month): bool
    // Logic: Query FeeDueItem::where('student_id', $studentId)->where('student_service_enrollment_id', $enrollment->id)->where('academic_year_id', $academicYearId)->where('billing_year', $month['year'])->where('billing_month', $month['month'])->exists()
    public function dueItemsExist(int $studentId, StudentServiceEnrollment $enrollment, int $academicYearId, array $month): bool
    {
        $feeType = FeeType::where('code', $enrollment->feeService->code)->first();
        if (!$feeType) {
            return false;
        }

        return FeeDueItem::where('student_id', $studentId)
            ->where('fee_type_id', $feeType->id)
            ->where('academic_year_id', $academicYearId)
            ->where('billing_year', $month['year'])
            ->where('billing_month', $month['month'])
            ->exists();
    }

    // Method 3 â resolveMonthlyAmount(StudentServiceEnrollment $enrollment, array $month): float
    // Logic: Build month string YYYY-MM. Query FeePlan::where('id', $enrollment->fee_plan_id)->where('effective_from_bs', '<=', $monthStr)
    // ->where(function($q) use ($monthStr) { $q->whereNull('effective_to_bs')->orWhere('effective_to_bs', '>=', $monthStr); })->orderBy('effective_from_bs', 'desc')->first(). Return $plan->amount ?? $enrollment->enrolled_amount ?? 0.
    public function resolveMonthlyAmount(StudentServiceEnrollment $enrollment, array $month): float
    {
        $monthStr = sprintf('%d-%02d', $month['year'], $month['month']);

        $plan = FeePlan::where('id', $enrollment->fee_plan_id)
            ->where('effective_from_bs', '<=', $monthStr)
            ->where(function ($q) use ($monthStr) {
                $q->whereNull('effective_to_bs')->orWhere('effective_to_bs', '>=', $monthStr);
            })
            ->orderBy('effective_from_bs', 'desc')
            ->first();

        return $plan?->amount ?? ($enrollment->enrolled_amount ?? 0);
    }
}
