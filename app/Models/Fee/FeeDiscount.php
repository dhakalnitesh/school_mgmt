<?php

namespace App\Models\Fee;

use App\Models\AcademicYear;
use App\Models\StudentCategory;
use App\Models\StudentType;
use Illuminate\Database\Eloquent\Model;

class FeeDiscount extends Model
{
    protected $fillable = [
        'name',
        'type',
        'value',
        'student_category_id',
        'student_type_id',
        'academic_year_id',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function studentCategory()
    {
        return $this->belongsTo(StudentCategory::class);
    }

    public function studentType()
    {
        return $this->belongsTo(StudentType::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }
}
