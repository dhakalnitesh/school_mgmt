<?php

namespace App\Models\Exam;

use Anuzpandey\LaravelNepaliDate\LaravelNepaliDate;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Model;
class ExamScheduleSubject extends Model
{
    protected $fillable = [
        'exam_schedule_id', 'subject_id', 'exam_date',
        'start_time', 'end_time',
        'full_marks_th', 'pass_marks_th',
        'full_marks_pr', 'pass_marks_pr',
        'credit_hours',
    ];

    protected function casts(): array
    {
        return [
            'full_marks_th' => 'integer',
            'pass_marks_th' => 'integer',
            'full_marks_pr' => 'integer',
            'pass_marks_pr' => 'integer',
        ];
    }

    public function getExamDateAttribute($value)
    {
        if (!$value) return null;
        try {
            return LaravelNepaliDate::from($value)->toNepaliDate();
        } catch (\Exception $e) {
            return null;
        }
    }

    public function setExamDateAttribute($value)
    {
        if (!$value) {
            $this->attributes['exam_date'] = null;
            return;
        }
        try {
            $this->attributes['exam_date'] = LaravelNepaliDate::from($value)->toEnglishDate();
        } catch (\Exception $e) {
            $this->attributes['exam_date'] = null;
        }
    }

    public function schedule()
    {
        return $this->belongsTo(ExamSchedule::class, 'exam_schedule_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function marks()
    {
        return $this->hasMany(ExamMark::class, 'exam_schedule_subject_id');
    }
}