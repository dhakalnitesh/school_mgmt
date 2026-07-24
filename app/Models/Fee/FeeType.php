<?php

namespace App\Models\Fee;

use Illuminate\Database\Eloquent\Model;

class FeeType extends Model
{
    protected $fillable = [
        'name',
        'code',
        'description',
        'frequency',
        'tax_percent',
        'is_active',
        'refundable',
        'fineable',
        'discountable',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'tax_percent' => 'decimal:2',
            'refundable' => 'boolean',
            'fineable' => 'boolean',
            'discountable' => 'boolean',
        ];
    }


    public function structures()
    {
        return $this->hasMany(FeeStructure::class);
    }

    public function assignments()
    {
        return $this->hasMany(FeeAssignment::class);
    }
}
