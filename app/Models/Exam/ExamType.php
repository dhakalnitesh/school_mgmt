<?php

namespace App\Models\Exam;

use App\Models\Exam\ExamSchedule;
use Illuminate\Database\Eloquent\Model;

class ExamType extends Model
{
   protected $fillable = ['name', 'code', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function schedules()
    {
        return $this->hasMany(ExamSchedule::class, 'exam_type_id');
    }
}
