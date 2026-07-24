<?php

namespace App\Models\Exam;

use Illuminate\Database\Eloquent\Model;

class ExamGradeBoundary extends Model
{
   protected $fillable = [
        'grade_letter', 'min_percentage', 'max_percentage',
        'grade_point', 'is_passing', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'min_percentage' => 'decimal:2',
            'max_percentage' => 'decimal:2',
            'grade_point' => 'decimal:2',
            'is_passing' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Given a percentage, return the matching grade.
     * Example: 85% -> the grade row where 80 <= 85 <= 89 (e.g. 'A')
     */
    public static function getGrade(float $percentage): ?self
    {
        return static::where('is_active', true)
            ->where('min_percentage', '<=', $percentage)
            ->where('max_percentage', '>=', $percentage)
            ->first();
    }
}
