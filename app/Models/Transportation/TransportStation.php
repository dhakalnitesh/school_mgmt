<?php

namespace App\Models\Transportation;

use App\Models\AcademicYear;
use App\Models\Fee\FeePlan;
use Illuminate\Database\Eloquent\Model;

class TransportStation extends Model
{
    protected $fillable = [
        'name',
        'route_id',
        'academic_year_id',
        'pickup_time',
        'drop_time',
        'fee',
        'fee_plan_id',
        'status',
        'remarks',
    ];

    public function route()
    {
        return $this->belongsTo(TransportRoute::class, 'route_id');
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function feePlan()
    {
        return $this->belongsTo(FeePlan::class);
    }
}
