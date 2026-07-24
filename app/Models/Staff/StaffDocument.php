<?php

namespace App\Models\Staff;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'staff_id',

        'passport_photo',
        'citizenship_front_photo',
        'citizenship_back_photo',
        'police_verification_certificate',
        'character_certificate',
        'resume_cv',

        'secondary_marksheet',
        'higher_secondary_marksheet',
        'bachelor_certificate',
        'master_certificate',
        'experience_certificate',

        'teaching_license',
        'appointment_letter',
        'contract_document',
        'medical_certificate',
        'training_certificate',
        'driving_license',
        'pan_card',
        'bank_document',

        'remarks',
    ];

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }
}
