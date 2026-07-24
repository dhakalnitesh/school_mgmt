<?php

namespace App\Models;

use App\Models\Staff\Staff;
use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    protected $fillable = [
        'driver_id',
        'conductor_id',
        'vehicle_number',
        'seat_capacity',
        'vehicle_type',
        'status',
    ];

    public function driver()
    {
        return $this->belongsTo(Staff::class, 'driver_id');
    }

    public function conductor()
    {
        return $this->belongsTo(Staff::class, 'conductor_id');
    }
}
