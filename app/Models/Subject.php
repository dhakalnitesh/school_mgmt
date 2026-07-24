<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    protected $fillable = ['name', 'code','subject_types_id'];

    public function grades()
    {
        return $this->belongsToMany(
            Grade::class,
            'grade_subjects'
        )->withTimestamps();
    }

    public function subjectType()
    {
        return $this->belongsTo(SubjectType::class, 'subject_types_id');
    }
}
