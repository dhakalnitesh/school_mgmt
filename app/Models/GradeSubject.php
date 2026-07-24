<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GradeSubject extends Model
{
    protected $fillable = [
        'grade_id',
        'subject_id',
        'sort_order',
    ];
}
