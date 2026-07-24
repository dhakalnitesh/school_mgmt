<?php

namespace App\Models;

use App\Models\Exam\ExamSchedule;
use Illuminate\Database\Eloquent\Model;
use App\Models\Section;

class Grade extends Model
{
    protected $fillable = [
        'name',
        'code',
        'level',
    ];

    public function examSchedules()
    {
        return $this->hasMany(ExamSchedule::class);
    }

    public function subjects()
    {
        return $this->belongsToMany(Subject::class, 'grade_subjects')->withTimestamps();
    }

    public function sections()
    {
        return $this->belongsToMany(
            Section::class,
            'grade_sections'
        )->withTimestamps();
    }

    public function academicYears()
    {
        return $this->belongsToMany(AcademicYear::class, 'academic_year_grade')->withTimestamps();
    }

    public function classTeachers()
    {
        return $this->hasMany(ClassTeacher::class);
    }
}
