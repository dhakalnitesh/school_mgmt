<?php

namespace App\Http\Requests\Staff\TeacherSubject;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'staff_id' => ['nullable', 'exists:staff,id'],
            'section_id' => ['nullable', 'exists:sections,id'],
            'shift' => ['nullable', 'string', 'in:Morning,Day,Evening'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'string'],
            'credit_hours' => ['nullable', 'numeric', 'min:0', 'max:99.99'],
            'periods_per_week' => ['nullable', 'integer', 'min:0', 'max:40'],
        ];
    }
}
