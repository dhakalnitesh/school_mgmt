<?php

namespace App\Services;

use App\Models\Student;

class StudentCodeService
{
    public static function generateCode(): string
    {
        $year = date('Y');

        $lastId = Student::max('id') ?? 0;
        $next = $lastId + 1;

        return 'SCH-' . $year . '-' . str_pad($next, 4, '0', STR_PAD_LEFT);
    }

    public static function generateRegistration(): string
    {
        $year = date('Y');

        $lastId = Student::max('id') ?? 0;
        $next = $lastId + 1;

        return 'REG-' . $year . '-' . str_pad($next, 5, '0', STR_PAD_LEFT);
    }
}
