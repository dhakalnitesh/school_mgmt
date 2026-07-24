<?php

namespace App\Models\Fee;

use Anuzpandey\LaravelNepaliDate\LaravelNepaliDate;
use Illuminate\Database\Eloquent\Model;

class FeePlan extends Model
{
    protected $fillable = [
        'fee_service_id', 'academic_year_id', 'grade_id',
        'name', 'amount', 'billing_frequency',
        'effective_from_bs', 'effective_to_bs', 'is_active',
    ];

    protected $attributes = [
        'billing_frequency' => 'monthly',
    ];

    protected $appends = ['effective_status'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function feeService()
    {
        return $this->belongsTo(FeeService::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(\App\Models\AcademicYear::class);
    }

    public function grade()
    {
        return $this->belongsTo(\App\Models\Grade::class);
    }

    public function enrollments()
    {
        return $this->hasMany(StudentServiceEnrollment::class);
    }

    public function getEffectiveStatusAttribute(): string
    {
        $currentBs = substr(LaravelNepaliDate::from(now()->toDateString())->toNepaliDate(), 0, 7);

        if ($this->effective_to_bs && $this->effective_to_bs < $currentBs) {
            return 'expired';
        }

        if (!$this->is_active) {
            return 'inactive';
        }

        if ($this->effective_from_bs && $this->effective_from_bs > $currentBs) {
            return 'upcoming';
        }

        return 'active';
    }
}
