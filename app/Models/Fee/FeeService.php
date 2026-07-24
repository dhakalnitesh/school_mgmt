<?php

namespace App\Models\Fee;

use App\Models\Fee\FeePlan;
use Illuminate\Database\Eloquent\Model;

class FeeService extends Model
{
    protected $fillable = [
        'name', 'code', 'category', 'is_active', 'description',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function feePlans()
    {
        return $this->hasMany(FeePlan::class);
    }

    public function feeType()
    {
        return $this->hasOne(FeeType::class, 'code', 'code');
    }
}
