<?php

namespace App\Models\Billing;

use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Anuzpandey\LaravelNepaliDate\LaravelNepaliDate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Collection extends Model
{
    protected $table = 'fee_collections';

    protected $fillable = [
        'student_id',
        'academic_year_id',
        'grade_id',
        'section_id',
        'receipt_no',
        'reference_no',
        'from_date',
        'from_miti',
        'to_date',
        'to_miti',
        'payment_date_ad',
        'payment_date_bs',
        'payment_method',
        'total_paid',
        'total_amt',
        'payment_amt',
        'net_amount',
        'due_amount',
        'is_due_clear',
        'is_bill_clear',
        'perv_due_amt',
        'discount_amount',
        'tax_amount',
        'remarks',
        'collected_by',
        'billing_by',
        'cancelled_at',
        'cancellation_reason',
        'cancelled_by',
        'refund_amount',
    ];

    protected function casts(): array
    {
        return [
            'total_paid' => 'decimal:2',
            'total_amt' => 'decimal:2',
            'payment_amt' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'due_amount' => 'decimal:2',
            'perv_due_amt' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'refund_amount' => 'decimal:2',
            'payment_date_ad' => 'date',
            'from_date' => 'date',
            'to_date' => 'date',
            'cancelled_at' => 'datetime',
            'is_due_clear' => 'boolean',
            'is_bill_clear' => 'boolean',
        ];
    }

    public function cancelledBy()
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function grade()
    {
        return $this->belongsTo(Grade::class);
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function collectedBy()
    {
        return $this->belongsTo(User::class, 'collected_by');
    }

    public function items()
    {
        return $this->hasMany(CollectionItem::class, 'fee_collection_id');
    }
}
