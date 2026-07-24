<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentAttendance extends Model
{
    protected $table = 'student_attendance';

    protected $fillable = [
        'academic_year_id',
        'grade_id',
        'section_id',
        'student_id',
        'attendance_date',
        'attendance_date_bs',
        'status',
        'remarks',
        'recorded_by',
        'updated_by',
    ];

    protected $casts = [
        'attendance_date' => 'date',
    ];

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeForClass($query, int $academicYearId, int $gradeId, int $sectionId)
    {
        return $query->where('academic_year_id', $academicYearId)
            ->where('grade_id', $gradeId)
            ->where('section_id', $sectionId);
    }

    public function scopeForDate($query, $date)
    {
        return $query->where('attendance_date', $date);
    }
}
