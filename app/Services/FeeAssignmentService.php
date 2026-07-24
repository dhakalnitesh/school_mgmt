<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Fee\FeeAssignment;
use App\Models\Fee\FeeDiscount;
use App\Models\Fee\FeeDueItem;
use App\Models\Fee\FeeService;
use App\Models\Fee\FeeStructure;
use App\Models\Fee\FeeType;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

class FeeAssignmentService
{
    public function generateForStudent(Student $student, int $academicYearId, ?int $gradeId = null): int
    {
        $gradeId = $gradeId ?? $student->academicRecords()
            ->where('academic_year_id', $academicYearId)
            ->first()?->grade_id;

        if (!$gradeId) return 0;

        $academicYear = AcademicYear::find($academicYearId);
        $bsMonths = $academicYear ? $this->getBsMonths($academicYear->start_miti, $academicYear->end_miti) : [];
        $yearMonths = count($bsMonths);

        if ($yearMonths === 0) return 0;

        $structures = FeeStructure::with('feeType')
            ->where('grade_id', $gradeId)
            ->where('academic_year_id', $academicYearId)
            ->get();

        // Filter out structures linked to optional fee services (handled by OptionalServiceBillingService)
        $serviceCodes = FeeService::pluck('code');
        $structures = $structures->reject(fn($s) => $serviceCodes->contains($s->feeType->code));

        if ($structures->isEmpty()) return 0;

        // Resolve ONE discount per student — no stacking multiple benefits
        $studentDiscount = $this->resolveStudentDiscount($student, $academicYearId);

        // Calculate total annual amount for proportional flat discount distribution
        $totalAnnualAmount = 0;
        foreach ($structures as $structure) {
            if ($structure->feeType->discountable) {
                $amount = $structure->amount;
                $isMonthly = $structure->feeType->frequency === 'monthly';
                $totalAnnualAmount += $isMonthly ? $amount * $yearMonths : $amount;
            }
        }

        $created = 0;

        foreach ($structures as $structure) {
            $exists = FeeAssignment::where('student_id', $student->id)
                ->where('fee_type_id', $structure->fee_type_id)
                ->where('academic_year_id', $academicYearId)
                ->exists();

            if ($exists) continue;

            $monthlyAmount = $structure->amount;
            $frequency = $structure->feeType->frequency;
            $isMonthly = $frequency === 'monthly';
            $annualAmount = match ($frequency) {
                'term' => $monthlyAmount * ($academicYear?->number_of_terms ?? 4),
                'monthly' => $monthlyAmount * $yearMonths,
                default => $monthlyAmount,
            };

            $discountPercent = 0;
            $discountAmount = 0;

            if ($structure->feeType->discountable && $studentDiscount) {
                if ($studentDiscount->type === 'percentage') {
                    $discountPercent = min((float) $studentDiscount->value, 100);
                    $discountAmount = $annualAmount * $discountPercent / 100;
                } else {
                    // Flat discount: distribute proportionally across discountable fee types
                    $ratio = $totalAnnualAmount > 0
                        ? $annualAmount / $totalAnnualAmount
                        : 0;
                    $proportionalFlat = (float) $studentDiscount->value * $ratio;
                    $discountAmount = min($proportionalFlat, $annualAmount);
                }
                $discountAmount = min($discountAmount, $annualAmount);
            }

            $taxPercent = $structure->feeType->tax_percent;
            $discountableAmount = $annualAmount - $discountAmount;
            $taxAmount = $discountableAmount * ($taxPercent / 100);
            $finalAmount = $discountableAmount + $taxAmount;

            $assignment = FeeAssignment::create([
                'student_id' => $student->id,
                'fee_type_id' => $structure->fee_type_id,
                'academic_year_id' => $academicYearId,
                'original_amount' => $annualAmount,
                'discount_percent' => $discountPercent,
                'discount_amount' => $discountAmount,
                'tax_percent' => $taxPercent,
                'tax_amount' => $taxAmount,
                'final_amount' => $finalAmount,
                'refundable' => $structure->feeType->refundable,
                'fineable' => $structure->feeType->fineable,
                'paid_amount' => 0,
                'status' => 'pending',
            ]);
            $created++;

            $this->createDueItems($assignment, $bsMonths, $monthlyAmount, $discountPercent, $discountAmount, $taxPercent, $structure->feeType->frequency, $yearMonths, $academicYear);
        }

        // Ensure existing assignments (from before migration) also get due items
        $allAssignments = FeeAssignment::with('feeType')->where('student_id', $student->id)
            ->where('academic_year_id', $academicYearId)
            ->get();

        foreach ($allAssignments as $assignment) {
            $hasDueItems = FeeDueItem::where('fee_assignment_id', $assignment->id)->exists();
            if ($hasDueItems) continue;

            $feeType = $assignment->feeType;
            $isMonthly = $feeType?->frequency === 'monthly';

            // For existing assignments, use final_amount directly (already includes discount + tax)
            $monthlyAmount = $isMonthly ? $assignment->final_amount / $yearMonths : $assignment->final_amount;

            $this->createDueItems($assignment, $bsMonths, $monthlyAmount, 0, 0, 0, $feeType?->frequency ?? 'yearly', $yearMonths, $academicYear);
            $created++;
        }
        return $created;
    }

    /**
     * Resolve the ONE discount a student qualifies for.
     *
     * Priority (high → low):
     *   1. Discount matching BOTH student_category_id AND student_type_id
     *   2. Discount matching student_category_id only
     *   3. Discount matching student_type_id only
     *
     * At the same priority, the higher value wins.
     * Returns null if no discount applies.
     */
    private function resolveStudentDiscount(Student $student, int $academicYearId): ?FeeDiscount
    {
        $discounts = FeeDiscount::where('is_active', true)
            ->where(function ($q) use ($academicYearId) {
                $q->where('academic_year_id', $academicYearId)
                    ->orWhereNull('academic_year_id');
            })
            ->get();

        if ($discounts->isEmpty()) return null;

        $catId = $student->student_category_id;
        $typeId = $student->student_type_id;

        $candidates = [];

        foreach ($discounts as $d) {
            $dCat = $d->student_category_id;
            $dType = $d->student_type_id;
            $catMatch = $dCat && $catId && (int) $dCat === (int) $catId;
            $typeMatch = $dType && $typeId && (int) $dType === (int) $typeId;

            // Discount with both category + type: student must match BOTH
            if ($dCat && $dType) {
                if ($catMatch && $typeMatch) {
                    $candidates[] = ['discount' => $d, 'priority' => 3];
                }
                continue;
            }

            // Discount with category only
            if ($dCat && !$dType && $catMatch) {
                $candidates[] = ['discount' => $d, 'priority' => 2];
                continue;
            }

            // Discount with type only
            if ($dType && !$dCat && $typeMatch) {
                $candidates[] = ['discount' => $d, 'priority' => 1];
                continue;
            }
        }

        if (empty($candidates)) return null;

        // Sort by priority descending, then value descending
        usort($candidates, function (array $a, array $b) {
            if ($a['priority'] !== $b['priority']) {
                return $b['priority'] - $a['priority'];
            }
            return (float) $b['discount']->value - (float) $a['discount']->value;
        });

        return $candidates[0]['discount'];
    }

    private function createDueItems(
        FeeAssignment $assignment,
        array $bsMonths,
        float $monthlyAmount,
        float $discountPercent,
        float $discountAmount,
        float $taxPercent,
        string $frequency,
        int $yearMonths,
        ?AcademicYear $academicYear = null
    ): void {
        if ($frequency === 'monthly') {
            foreach ($bsMonths as $bsMonth) {
                $monthlyDue = $monthlyAmount;
                $monthlyDiscount = $discountPercent > 0
                    ? $monthlyDue * ($discountPercent / 100)
                    : ($discountAmount > 0 ? $discountAmount / $yearMonths : 0);

                $monthlyAfterDiscount = $monthlyDue - $monthlyDiscount;
                $monthlyTax = $monthlyAfterDiscount * ($taxPercent / 100);
                $monthlyFinal = $monthlyAfterDiscount + $monthlyTax;
                $monthlyFinal = round($monthlyFinal, 2);

                FeeDueItem::create([
                    'student_id' => $assignment->student_id,
                    'fee_type_id' => $assignment->fee_type_id,
                    'academic_year_id' => $assignment->academic_year_id,
                    'fee_assignment_id' => $assignment->id,
                    'billing_year' => $bsMonth['year'],
                    'billing_month' => $bsMonth['month'],
                    'amount' => $monthlyFinal,
                    'paid_amount' => 0,
                    'status' => 'pending',
                ]);
            }
        } elseif ($frequency === 'term') {
            $numTerms = $academicYear?->number_of_terms ?? 4;
            $totalMonths = count($bsMonths);
            $termStep = $totalMonths / $numTerms;

            $termIndices = [];
            for ($t = 1; $t <= $numTerms; $t++) {
                $idx = (int) round($t * $termStep) - 1;
                if ($idx >= 0 && $idx < $totalMonths) {
                    $termIndices[$idx] = true;
                }
            }

            foreach ($bsMonths as $index => $bsMonth) {
                if (!isset($termIndices[$index])) continue;

                $monthlyDue = $monthlyAmount;
                $monthlyDiscount = $discountPercent > 0
                    ? $monthlyDue * ($discountPercent / 100)
                    : ($discountAmount > 0 ? $discountAmount / $numTerms : 0);

                $monthlyAfterDiscount = $monthlyDue - $monthlyDiscount;
                $monthlyTax = $monthlyAfterDiscount * ($taxPercent / 100);
                $monthlyFinal = round($monthlyAfterDiscount + $monthlyTax, 2);

                FeeDueItem::create([
                    'student_id' => $assignment->student_id,
                    'fee_type_id' => $assignment->fee_type_id,
                    'academic_year_id' => $assignment->academic_year_id,
                    'fee_assignment_id' => $assignment->id,
                    'billing_year' => $bsMonth['year'],
                    'billing_month' => $bsMonth['month'],
                    'amount' => $monthlyFinal,
                    'paid_amount' => 0,
                    'status' => 'pending',
                ]);
            }
        } else {
            // yearly, one_time: single row at the first BS month
            foreach ($bsMonths as $bsMonth) {
                if ($bsMonth !== $bsMonths[0]) continue;
                FeeDueItem::create([
                    'student_id' => $assignment->student_id,
                    'fee_type_id' => $assignment->fee_type_id,
                    'academic_year_id' => $assignment->academic_year_id,
                    'fee_assignment_id' => $assignment->id,
                    'billing_year' => $bsMonth['year'],
                    'billing_month' => $bsMonth['month'],
                    'amount' => $assignment->final_amount,
                    'paid_amount' => 0,
                    'status' => 'pending',
                ]);
            }
        }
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
