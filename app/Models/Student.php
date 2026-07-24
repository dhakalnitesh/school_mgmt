<?php

namespace App\Models;

use App\Models\Exam\ExamMark;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    protected $fillable = [
        'name',
        'user_id',
        'student_code',
        'registration_no',
        'gender',
        'date_of_birth',
        'province_id',
        'district_id',
        'municipal_id',
        'ward',
        'tole',
        'cu_province_id',
        'cu_district_id',
        'cu_municipal_id',
        'cu_ward',
        'cu_tole',
        'photo',
        'emis_id',
        'document',
        'citizenship_birth_certificate',
        'registration_date',
        'dob_bs',
        'email',
        'student_type_id',
        'student_category_id',
    ];
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function province()
    {
        return $this->belongsTo(Province::class, 'province_id');
    }
    public function district()
    {
        return $this->belongsTo(District::class, 'district_id');
    }
    public function municipal()
    {
        return $this->belongsTo(Municipal::class, 'municipal_id');
    }
    public function currentProvince()
    {
        return $this->belongsTo(Province::class, 'cu_province_id');
    }

    public function currentDistrict()
    {
        return $this->belongsTo(District::class, 'cu_district_id');
    }

    public function currentMunicipal()
    {
        return $this->belongsTo(Municipal::class, 'cu_municipal_id');
    }

    public function examMarks()
    {
        return $this->hasMany(ExamMark::class);
    }

    public function academicRecords()
    {
        return $this->hasMany(StudentAcademicRecord::class);
    }

    public function parentDetail()
    {
        return $this->hasOne(StdParentDetail::class);
    }

    public function transport()
    {
        return $this->hasOne(\App\Models\Transportation\Transportation::class);
    }

    public function dueItems()
    {
        return $this->hasMany(\App\Models\Fee\FeeDueItem::class);
    }

    public function previousSchool()
    {
        return $this->hasOne(\App\Models\StudentPreviousSchoolRecord::class);
    }

    public function studentType()
    {
        return $this->belongsTo(StudentType::class);
    }

    public function studentCategory()
    {
        return $this->belongsTo(StudentCategory::class);
    }

    public function studentServiceEnrollments()
    {
        return $this->hasMany(\App\Models\Fee\StudentServiceEnrollment::class);
    }

    public function activeServiceEnrollments()
    {
        return $this->hasMany(\App\Models\Fee\StudentServiceEnrollment::class)->where('status', 'active');
    }
}
