<?php

namespace App\Http\Requests\Staff\ClassTeacher;

use App\Models\ClassTeacher;
use Illuminate\Foundation\Http\FormRequest;

class StoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'assignments' => ['required', 'array', 'min:1'],
            'assignments.*.grade_id' => ['required', 'exists:grades,id'],
            'assignments.*.section_id' => ['required', 'exists:sections,id'],
            'assignments.*.staff_id' => ['nullable', 'exists:staff,id'],
            'assignments.*.start_date' => ['nullable', 'string'],
            'assignments.*.end_date' => ['nullable', 'string'],
            'academic_year_id' => ['required', 'exists:academic_years,id'],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $assignments = $this->input('assignments', []);
            $academicYearId = $this->input('academic_year_id');

            $seenStaff = [];

            foreach ($assignments as $index => $assignment) {
                $staffId = $assignment['staff_id'] ?? null;
                $gradeId = $assignment['grade_id'];
                $sectionId = $assignment['section_id'];
                $id = $assignment['id'] ?? null;

                if (!$staffId) continue;

                if (isset($seenStaff[$staffId])) {
                    $validator->errors()->add(
                        "assignments.$index.staff_id",
                        "Staff member is already assigned as class teacher for another section in this batch."
                    );
                    continue;
                }
                $seenStaff[$staffId] = true;

                $sectionTaken = ClassTeacher::where('academic_year_id', $academicYearId)
                    ->where('grade_id', $gradeId)
                    ->where('section_id', $sectionId)
                    ->active()
                    ->when($id, fn($q) => $q->where('id', '!=', $id))
                    ->exists();

                if ($sectionTaken) {
                    $validator->errors()->add(
                        "assignments.$index.staff_id",
                        "This section already has an active class teacher."
                    );
                }

                $staffTaken = ClassTeacher::where('academic_year_id', $academicYearId)
                    ->where('staff_id', $staffId)
                    ->active()
                    ->when($id, fn($q) => $q->where('id', '!=', $id))
                    ->exists();

                if ($staffTaken) {
                    $validator->errors()->add(
                        "assignments.$index.staff_id",
                        "This staff member is already assigned as class teacher for another section this academic year."
                    );
                }
            }
        });
    }
}
