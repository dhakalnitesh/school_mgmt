<?php

namespace App\Models\Exam;


use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ExamMark extends Model
{
    protected $fillable = [
        'exam_schedule_subject_id', 'student_id',
        'marks_obtained_th', 'marks_obtained_pr',
        'is_absent', 'remarks', 'entered_by',
    ];

    protected function casts(): array
    {
        return [
            'marks_obtained_th' => 'decimal:2',
            'marks_obtained_pr' => 'decimal:2',
            'is_absent' => 'boolean',
        ];
    }

    public function scheduleSubject()
    {
        return $this->belongsTo(ExamScheduleSubject::class, 'exam_schedule_subject_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function enteredBy()
    {
        return $this->belongsTo(User::class, 'entered_by');
    }
}
