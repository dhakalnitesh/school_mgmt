<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\Student;

class StudentAdmissionUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Get model safely (route model binding)
        $student = $this->route('student');

        // If route returns ID instead of model
        if (!$student instanceof Student) {
            $student = Student::findOrFail($student);
        }

        $userId = $student->user_id;

        return [
            // USER
            'username' => ['required', 'string', 'max:255'],

            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],

            // BASIC INFO
            'name' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', 'string', Rule::in(['male', 'female', 'other'])],
            'date_of_birth' => ['nullable', 'date'],
            'dob_bs' => ['nullable', 'string', 'max:20'],
            'emis_id' => ['nullable', 'string', 'max:50'],

            // TYPE & CATEGORY
            'student_type_id' => ['nullable', 'exists:student_types,id'],
            'student_category_id' => ['nullable', 'exists:student_categories,id'],

            // FILES
            'photo' => ['nullable', 'image', 'max:2048'],
            'document' => ['nullable', 'file', 'max:5120'],
            'citizenship_birth_certificate' => ['nullable', 'file', 'max:5120'],

            // ADDRESS
            'province_id' => ['nullable', 'integer', 'exists:provinces,id'],
            'district_id' => ['nullable', 'integer', 'exists:districts,id'],
            'municipal_id' => ['nullable', 'integer', 'exists:municipals,id'],
            'ward' => ['nullable', 'string', 'max:20'],
            'tole' => ['nullable', 'string', 'max:255'],

            // PARENTS
            'father_name' => ['nullable', 'string', 'max:255'],
            'father_number' => ['nullable', 'string', 'max:20'],
            'father_occupation' => ['nullable', 'string', 'max:255'],

            'mother_name' => ['nullable', 'string', 'max:255'],
            'mother_number' => ['nullable', 'string', 'max:20'],
            'mother_occupation' => ['nullable', 'string', 'max:255'],

            'guardian_name' => ['nullable', 'string', 'max:255'],
            'guardian_contact_number' => ['nullable', 'string', 'max:20'],
            'guardian_occupation' => ['nullable', 'string', 'max:255'],
            'parent_email' => ['nullable', 'email'],

            // ACADEMIC
            'academic_year_id' => ['nullable', 'integer'],
            'grade_id' => ['nullable', 'integer'],
            'section_id' => ['nullable', 'integer'],
            'roll_no' => ['nullable', 'string', 'max:20'],
            'admission_date' => ['nullable', 'date'],
            'status' => ['nullable', 'string', 'max:50'],
            'remarks' => ['nullable', 'string'],

            // PREVIOUS SCHOOL
            'has_previous_school' => ['nullable', 'boolean'],
            'previous_school' => ['nullable', 'string', 'max:255'],
            'last_class' => ['nullable', 'string', 'max:50'],
            'gpa' => ['nullable', 'numeric', 'between:0,4'],
            'school_address' => ['nullable', 'string', 'max:255'],
            'gradesheet' => ['nullable', 'file', 'max:5120'],
            'transfer_certificate' => ['nullable', 'file', 'max:5120'],


        ];
    }
}