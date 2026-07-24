<?php

namespace App\Models;

use App\Models\Exam\ExamSchedule;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AcademicYear extends Model
{
    use HasFactory;
    protected $fillable = [
        'name',
        'start_date',
        'end_date',
        'start_miti',
        'end_miti',
        'is_active',
        'number_of_terms',
    ];

    public function examSchedules()
    {
        return $this->hasMany(ExamSchedule::class);
    }

    public function grade()
    {
        return $this->belongsToMany(Grade::class, 'academic_year_grade');
    }
}
