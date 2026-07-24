<?php

namespace App\Models\Transportation;

use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Model;

class TransportRoute extends Model
{
    protected $fillable = [
        'name',
        'start_point',
        'end_point',
        'remarks',
        'status',
        'vehicle_id',
    ];

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function transportations()
    {
        return $this->hasMany(Transportation::class, 'route_id');
    }
    public function station()
    {
        return $this->hasMany(TransportStation::class, 'route_id');
    }
}
