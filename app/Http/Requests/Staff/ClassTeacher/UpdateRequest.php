<?php

namespace App\Http\Requests\Staff\ClassTeacher;

use App\Models\ClassTeacher;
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
            'start_date' => ['nullable', 'string'],
            'end_date' => ['nullable', 'string'],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $assignment = ClassTeacher::findOrFail($this->route('id'));
            $staffId = $this->input('staff_id');

            if (!$staffId) return;

            $conflict = ClassTeacher::where('staff_id', $staffId)
                ->where('academic_year_id', $assignment->academic_year_id)
                ->where('status', 'active')
                ->where('id', '!=', $assignment->id)
                ->exists();

            if ($conflict) {
                $validator->errors()->add(
                    'staff_id',
                    'This staff member is already assigned as class teacher to another section this academic year.'
                );
            }
        });
    }
}
