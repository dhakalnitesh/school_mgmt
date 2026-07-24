<?php

namespace App\Models\Exam;

use Anuzpandey\LaravelNepaliDate\LaravelNepaliDate;
use App\Models\AcademicYear;
use App\Models\Exam\ExamScheduleSubject;
use App\Models\Grade;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ExamSchedule extends Model
{
    public function marks()
    {
        return $this->hasManyThrough(ExamMark::class, ExamScheduleSubject::class);
    }

    protected $fillable = [
        'exam_type_id',
        'grade_id',
        'academic_year_id',
        'name',
        'start_date',
        'end_date',
        'is_published',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    public function getStartDateAttribute($value)
    {
        if (!$value) return null;
        try {
            return LaravelNepaliDate::from($value)->toNepaliDate();
        } catch (\Exception $e) {
            return null;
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
            return null;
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

    public function examType()
    {
        return $this->belongsTo(ExamType::class);
    }

    public function grade()
    {
        return $this->belongsTo(Grade::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function subjects()
    {
        return $this->hasMany(ExamScheduleSubject::class, 'exam_schedule_id');
    }
}
