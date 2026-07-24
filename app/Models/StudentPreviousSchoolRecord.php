<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentPreviousSchoolRecord extends Model
{
    protected $fillable = [
        'student_id',
        'previous_school',
        'last_class',
        'certificate',
        'character_certificate',
        'gpa',
        'school_address',
        'gradesheet',
        'transfer_certificate',
        'tc_number',
        'leaving_date',
        'remarks'
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
