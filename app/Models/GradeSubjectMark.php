<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradeSubjectMark extends Model
{
    protected $fillable = [
        'subject_id',
        'grade_id',
        'academic_year_id',
        'subjects_type_id',

        'full_marks_th',
        'pass_marks_th',

        'full_marks_pr',
        'pass_marks_pr',

        'credit_hours',

        'consider_pm',
        'grace_marks',
    ];

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function subjectType(): BelongsTo
    {
        return $this->belongsTo(SubjectType::class, 'subjects_type_id');
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function scopeForExam($query, int $gradeId, int $academicYearId)
    {
        return $query->where('grade_id', $gradeId)
            ->where('academic_year_id', $academicYearId);
    }
}
