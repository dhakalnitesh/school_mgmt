<?php

namespace App\Models\Staff;

use Anuzpandey\LaravelNepaliDate\LaravelNepaliDate;
use App\Models\ClassTeacher;
use App\Models\District;
use App\Models\Municipal;
use App\Models\Province;
use App\Models\Subject;
use App\Models\TeacherSubjectAssignment;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Staff extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'employee_code',
        'name',
        'date_of_birth',
        'email',
        'phone',
        'id_card',
        'gender',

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

        'position',
        'department',
        'license_no',
        'joining_date',
        'end_date',
        'experience_years',
        'employment_type',

        'highest_qualification',
        'specialization',
        'university',
        'passing_year',

        'basic_salary',

        'status',
        'remarks',
    ];

    protected $casts = [
        'joining_date' => 'date',
        'end_date' => 'date',
        'passing_year' => 'integer',
        'experience_years' => 'integer',
        'basic_salary' => 'decimal:2',
    ];

    public function province()
    {
        return $this->belongsTo(Province::class);
    }

    public function district()
    {
        return $this->belongsTo(District::class);
    }

    public function municipal()
    {
        return $this->belongsTo(Municipal::class);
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

    public function documents()
    {
        return $this->hasOne(StaffDocument::class, 'staff_id');
    }

    public function teacherSubjects()
    {
        return $this->hasMany(TeacherSubjectAssignment::class, 'staff_id');
    }

    public function classTeacherAssignments()
    {
        return $this->hasMany(ClassTeacher::class, 'staff_id');
    }

    public function driverVehicles()
    {
        return $this->hasMany(Vehicle::class, 'driver_id');
    }

    public function conductorVehicles()
    {
        return $this->hasMany(Vehicle::class, 'conductor_id');
    }

    public function scopeTeaching($query)
    {
        return $query->where('type', 'teaching');
    }

    public function scopeNonTeaching($query)
    {
        return $query->where('type', 'non_teaching');
    }

    public function getDateOfBirthAttribute($value)
    {
        if (!$value) return null;
        try {
            return LaravelNepaliDate::from($value)->toNepaliDate();
        } catch (\Exception $e) {
            return $value;
        }
    }

    public function setDateOfBirthAttribute($value)
    {
        if (!$value) {
            $this->attributes['date_of_birth'] = null;
            return;
        }
        try {
            $this->attributes['date_of_birth'] = LaravelNepaliDate::from($value)->toEnglishDate();
        } catch (\Exception $e) {
            $this->attributes['date_of_birth'] = null;
        }
    }

    public function getJoiningDateAttribute($value)
    {
        if (!$value) return null;
        try {
            return LaravelNepaliDate::from($value)->toNepaliDate();
        } catch (\Exception $e) {
            return $value;
        }
    }

    public function setJoiningDateAttribute($value)
    {
        if (!$value) {
            $this->attributes['joining_date'] = null;
            return;
        }
        try {
            $this->attributes['joining_date'] = LaravelNepaliDate::from($value)->toEnglishDate();
        } catch (\Exception $e) {
            $this->attributes['joining_date'] = null;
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
}
