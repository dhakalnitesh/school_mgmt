<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Section extends Model
{
    use HasFactory;
    protected $fillable = [
        'name',
        'capacity',
    ];

    public function grades()
    {
        return $this->belongsToMany(
            Grade::class,
            'grade_sections'
        )->withTimestamps();
    }

    public function classTeacher()
    {
        return $this->hasOne(ClassTeacher::class)->where('status', 'active');
    }
}
