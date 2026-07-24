<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Holidays extends Model
{
    protected $fillable = [
        'title',
        'holiday_type',
        'from_date',
        'to_date',
        'from_date_bs',
        'to_date_bs',
        'total_days',
        'description',
        'is_paid',
        'academic_year_id',
        'created_by',
    ];

    protected $casts = [
        'from_date' => 'date',
        'to_date' => 'date',
        'is_paid' => 'boolean',
        'total_days' => 'integer',
    ];

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
