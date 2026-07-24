<?php

namespace App\Models\Billing;

use App\Models\Fee\FeeAssignment;
use App\Models\Fee\FeeDueItem;
use Illuminate\Database\Eloquent\Model;

class CollectionItem extends Model
{
    protected $table = 'fee_collection_items';

    protected $fillable = [
        'fee_collection_id',
        'fee_assignment_id',
        'student_service_enrollment_id',
        'fee_due_item_id',
        'billing_year',
        'billing_month',
        'particular_name',
        'fee_amount',
        'tax_amount',
        'amount_paid',
        'discount_amount',
        'due_amount',
        'due_clear',
        'fee_clear',
        'narration',
    ];

    protected function casts(): array
    {
        return [
            'fee_amount' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'due_amount' => 'decimal:2',
            'due_clear' => 'boolean',
            'fee_clear' => 'boolean',
            'billing_year' => 'integer',
            'billing_month' => 'integer',
        ];
    }

    public function collection()
    {
        return $this->belongsTo(Collection::class, 'fee_collection_id');
    }

    public function feeAssignment()
    {
        return $this->belongsTo(FeeAssignment::class);
    }

    public function feeDueItem()
    {
        return $this->belongsTo(FeeDueItem::class);
    }
}
