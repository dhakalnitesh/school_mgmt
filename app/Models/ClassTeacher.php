<?php

namespace App\Models;

use Anuzpandey\LaravelNepaliDate\LaravelNepaliDate;
use Illuminate\Database\Eloquent\Model;

class ClassTeacher extends Model
{
    protected $table = 'assign_class_teachers';

    protected $fillable = [
        'staff_id',
        'grade_id',
        'section_id',
        'academic_year_id',
        'status',
        'start_date',
        'end_date',
        'cancel_reason',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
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
        return $this->belongsTo(Staff\Staff::class, 'staff_id');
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
