<?php

namespace App\Models\Transportation;

use App\Models\Fee\StudentServiceEnrollment;
use Illuminate\Database\Eloquent\Model;

class TransportAssignment extends Model
{
    protected $fillable = [
        'student_service_enrollment_id', 'route_id', 'station_id',
        'pick_up_time', 'drop_time',
    ];

    protected function casts(): array
    {
        return [
            'pick_up_time' => 'datetime:H:i',
            'drop_time' => 'datetime:H:i',
        ];
    }

    public function enrollment()
    {
        return $this->belongsTo(StudentServiceEnrollment::class, 'student_service_enrollment_id');
    }

    public function route()
    {
        return $this->belongsTo(TransportRoute::class, 'route_id');
    }

    public function station()
    {
        return $this->belongsTo(TransportStation::class, 'station_id');
    }
}
