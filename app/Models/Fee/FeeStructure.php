<?php

namespace App\Models\Fee;

use App\Models\Grade;
use App\Models\AcademicYear;
use Illuminate\Database\Eloquent\Model;

class FeeStructure extends Model
{
    protected $fillable = [
        'fee_type_id',
        'grade_id',
        'academic_year_id',
        'amount',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public function feeType()
    {
        return $this->belongsTo(FeeType::class);
    }

    public function grade()
    {
        return $this->belongsTo(Grade::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }
}
