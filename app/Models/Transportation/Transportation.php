<?php

namespace App\Models\Transportation;

use App\Models\Student;
use Illuminate\Database\Eloquent\Model;

class Transportation extends Model
{
     protected $fillable = [
        'name',
        'route_id',
        'station_id',
        'student_id',
        'start_date',
        'end_date',
        'start_miti',
        'end_miti',
        'pick_up_time',
        'drop_time',
        'status',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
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
