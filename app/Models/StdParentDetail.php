<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StdParentDetail extends Model
{
    protected $table = 'std_parent_details';
    protected $fillable = [
        'student_id',

        'father_name',
        'father_number',
        'mother_name',
        'mother_number',
        'parent_email',
    'father_occupation',
        'mother_occupation',
        'guardian_name',
        'guardian_contact_number',
        'guardian_occupation',

        'province_id',
        'district_id',
        'municipal_id',

        'ward',
        'tole',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
    public function province()
    {
        return $this->belongsTo(Province::class);
    }
    public function district()
    {
        return $this->belongsTo(District::class);
    }
    public function municipal()
    {
        return $this->belongsTo(Municipal::class);
    }
}
