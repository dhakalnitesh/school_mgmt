<?php

namespace App\Models;

use Anuzpandey\LaravelNepaliDate\LaravelNepaliDate;
use App\Models\Staff\Staff;
use Illuminate\Database\Eloquent\Model;

class TeacherSubjectAssignment extends Model
{
    protected $table = 'assign_teacher_subject';

    protected $fillable = [
        'staff_id',
        'subject_id',
        'grade_id',
        'section_id',
        'academic_year_id',
        'start_date',
        'end_date',
        'start_time',
        'end_time',
        'shift',
        'credit_hours',
        'periods_per_week',
        'status',
        'cancel_reason',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'periods_per_week' => 'integer',
            'credit_hours' => 'decimal:2',
            'status' => 'string',
            'cancelled_at' => 'datetime',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function getStartDateAttribute($value)
    {
        if (!$value) return null;
        try {
            return LaravelNepaliDate::from($value)->toNepaliDate();
        } catch (\Exception $e) {
            return $value;
        }
    }

    public function setStartDateAttribute($value)
    {
        if (!$value) {
            $this->attributes['start_date'] = null;
            return;
        }
        try {
            $this->attributes['start_date'] = LaravelNepaliDate::from($value)->toEnglishDate();
        } catch (\Exception $e) {
            $this->attributes['start_date'] = null;
        }
    }

    public function getEndDateAttribute($value)
    {
        if (!$value) return null;
        try {
            return LaravelNepaliDate::from($value)->toNepaliDate();
        } catch (\Exception $e) {
            return $value;
        }
    }

    public function setEndDateAttribute($value)
    {
        if (!$value) {
            $this->attributes['end_date'] = null;
            return;
        }
        try {
            $this->attributes['end_date'] = LaravelNepaliDate::from($value)->toEnglishDate();
        } catch (\Exception $e) {
            $this->attributes['end_date'] = null;
        }
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function grade()
    {
        return $this->belongsTo(Grade::class);
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }
}
