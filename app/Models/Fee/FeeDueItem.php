<?php

namespace App\Models\Fee;

use App\Models\AcademicYear;
use App\Models\Fee\FeeType;
use App\Models\Student;
use Illuminate\Database\Eloquent\Model;

class FeeDueItem extends Model
{
    private static bool $recalculating = false;

    protected $fillable = [
        'student_id',
        'fee_type_id',
        'academic_year_id',
        'fee_assignment_id',
        'student_service_enrollment_id',
        'billing_year',
        'billing_month',
        'amount',
        'paid_amount',
        'discount_amount',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'billing_year' => 'integer',
            'billing_month' => 'integer',
        ];
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function feeType()
    {
        return $this->belongsTo(FeeType::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function feeAssignment()
    {
        return $this->belongsTo(FeeAssignment::class);
    }

    public function studentServiceEnrollment()
    {
        return $this->belongsTo(StudentServiceEnrollment::class, 'student_service_enrollment_id');
    }

    public function scopeMandatory($query)
    {
        return $query->whereNull('student_service_enrollment_id');
    }

    public function scopeOptional($query)
    {
        return $query->whereNotNull('student_service_enrollment_id');
    }

    public function applyDiscount(float $amount): void
    {
        $remaining = round($this->amount - $this->paid_amount - $this->discount_amount, 2);
        if ($amount > $remaining) {
            throw new \InvalidArgumentException(
                'Discount amount (Rs. ' . number_format($amount, 2) . ') exceeds the remaining due balance (Rs. ' . number_format($remaining, 2) . ').'
            );
        }
        if ($amount <= 0) return;
        $this->increment('discount_amount', $amount);
        $this->refresh();
        $this->recalculateStatus();
    }

    public function reverseDiscount(float $amount): void
    {
        $this->decrement('discount_amount', $amount);
        $this->refresh();
        $this->recalculateStatus();
    }

    public function recalculateStatus(): void
    {
        if (static::$recalculating) {
            $this->saveQuietly();
            return;
        }

        static::$recalculating = true;
        $this->status = $this->computeStatus();
        $this->save();
        static::$recalculating = false;
    }

    private function computeStatus(): string
    {
        $totalCredit = round($this->paid_amount + $this->discount_amount, 2);
        $due = round($this->amount, 2);

        if ($totalCredit <= 0) return 'pending';
        if ($totalCredit >= $due) return 'paid';
        return 'partial';
    }

    public function getBalanceAttribute(): float
    {
        return max(round($this->amount - $this->paid_amount - $this->discount_amount, 2), 0);
    }
}
