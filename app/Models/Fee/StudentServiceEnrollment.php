<?php

namespace App\Models\Fee;

use Anuzpandey\LaravelNepaliDate\LaravelNepaliDate;
use App\Models\AcademicYear;
use App\Models\Student;
use App\Models\Transportation\TransportAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class StudentServiceEnrollment extends Model
{
    protected $fillable = [
        'student_id', 'academic_year_id', 'fee_service_id', 'fee_plan_id',
        'enrolled_amount', 'effective_from_bs', 'effective_to_bs',
        'effective_from_ad', 'effective_to_ad',
        'status', 'remarks', 'closed_by',
    ];

    protected function casts(): array
    {
        return [
            'enrolled_amount' => 'decimal:2',
       
        ];
    }

    public function setEffectiveFromBsAttribute($value)
    {
        $this->attributes['effective_from_bs'] = $value;
        try {
            $this->attributes['effective_from_ad'] = LaravelNepaliDate::from($value)->toEnglishDate();
        } catch (\Exception $e) {
            $this->attributes['effective_from_ad'] = null;
        }
    }

    public function setEffectiveToBsAttribute($value)
    {
        $this->attributes['effective_to_bs'] = $value;
        try {
            $this->attributes['effective_to_ad'] = LaravelNepaliDate::from($value)->toEnglishDate();
        } catch (\Exception $e) {
            $this->attributes['effective_to_ad'] = null;
        }
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function feeService()
    {
        return $this->belongsTo(FeeService::class);
    }

    public function feePlan()
    {
        return $this->belongsTo(FeePlan::class);
    }

    public function feeDueItems()
    {
        return $this->hasMany(FeeDueItem::class, 'student_service_enrollment_id');
    }

    public function transportAssignment()
    {
        return $this->hasOne(TransportAssignment::class, 'student_service_enrollment_id');
    }

    public function closedBy()
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeByService($query, $serviceId)
    {
        return $query->where('fee_service_id', $serviceId);
    }
}
