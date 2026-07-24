<?php

namespace App\Models\Fee;

use App\Models\AcademicYear;
use App\Models\Billing\CollectionItem;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class FeeAssignment extends Model
{
    protected $fillable = [
        'student_id',
        'fee_type_id',
        'academic_year_id',
        'original_amount',
        'discount_percent',
        'discount_amount',
        'tax_percent',
        'tax_amount',
        'final_amount',
        'paid_amount',
        'refundable',
        'fineable',
        'due_date_ad',
        'due_date_bs',
        'status',
        'remarks',
        'waived_by',//cleared_by
        'waived_at', //cleared_at
    ];

    protected $appends = ['balance'];

    protected function casts(): array
    {
        return [
            'original_amount' => 'decimal:2',
            'discount_percent' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_percent' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'final_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'refundable' => 'boolean',
            'fineable' => 'boolean',
            'waived_at' => 'datetime',
        ];
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function feeType()
    {
        return $this->belongsTo(FeeType::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function waivedBy()
    {
        return $this->belongsTo(User::class, 'waived_by');
    }

    public function collectionItems()
    {
        return $this->hasMany(CollectionItem::class);
    }

    public function dueItems()
    {
        return $this->hasMany(FeeDueItem::class);
    }

    public function getBalanceAttribute()
    {
        return $this->final_amount - $this->paid_amount;
    }
}
