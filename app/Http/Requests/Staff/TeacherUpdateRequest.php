<?php

namespace App\Http\Requests\Staff;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TeacherUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $teacherId = $this->route('staff');

        return [
            'employee_code' => [
                'nullable', 'string', 'max:255',
                Rule::unique('staff', 'employee_code')->ignore($teacherId),
            ],
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'nullable', 'email', 'max:255',
                Rule::unique('staff', 'email')->ignore($teacherId),
            ],
            'phone' => ['nullable', 'string', 'max:20'],
            'id_card' => [
                'nullable', 'string', 'max:255',
                Rule::unique('staff', 'id_card')->ignore($teacherId),
            ],
            'date_of_birth' => ['nullable', 'string'],
            'gender' => ['nullable', Rule::in(['male', 'female', 'other'])],

            'province_id' => ['nullable', 'exists:provinces,id'],
            'district_id' => ['nullable', 'exists:districts,id'],
            'municipal_id' => ['nullable', 'exists:municipals,id'],
            'ward' => ['nullable', 'string', 'max:255'],
            'tole' => ['nullable', 'string', 'max:255'],

            'cu_province_id' => ['nullable', 'exists:provinces,id'],
            'cu_district_id' => ['nullable', 'exists:districts,id'],
            'cu_municipal_id' => ['nullable', 'exists:municipals,id'],
            'cu_ward' => ['nullable', 'string', 'max:255'],
            'cu_tole' => ['nullable', 'string', 'max:255'],

            'position' => ['nullable', 'string', 'max:255'],
            'license_no' => ['nullable', 'string', 'max:255'],
            'joining_date' => ['nullable', 'string'],
            'end_date' => ['nullable', 'string'],
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:70'],
            'employment_type' => ['required', Rule::in(['full_time', 'part_time', 'contract', 'temporary'])],

            'highest_qualification' => ['nullable', 'string', 'max:255'],
            'specialization' => ['nullable', 'string', 'max:255'],
            'university' => ['nullable', 'string', 'max:255'],
            'passing_year' => ['nullable', 'integer', 'min:1950', 'max:2100'],

            'basic_salary' => ['nullable', 'numeric', 'min:0'],

            'status' => ['required', Rule::in(['pending', 'active', 'inactive', 'resigned', 'terminated', 'retired', 'suspended', 'vacation'])],

            'remarks' => ['nullable', 'string'],

            'passport_photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'citizenship_front_photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'citizenship_back_photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'police_verification_certificate' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'character_certificate' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'resume_cv' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
            'bank_document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'secondary_marksheet' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'higher_secondary_marksheet' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'bachelor_certificate' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'master_certificate' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'teaching_license' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'experience_certificate' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'employee_code.unique' => 'This employee code is already taken.',
            'name.required' => 'Teacher name is required.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'This email is already registered.',
            'id_card.unique' => 'This ID card number already exists.',
            'gender.in' => 'Gender must be male, female, or other.',
            'employment_type.required' => 'Employment type is required.',
            'employment_type.in' => 'Invalid employment type selected.',
            'status.required' => 'Status is required.',
            'status.in' => 'Invalid status selected.',
            'passing_year.integer' => 'Passing year must be a valid year.',
            'experience_years.integer' => 'Experience years must be a number.',
            'basic_salary.numeric' => 'Basic salary must be a number.',
            'basic_salary.min' => 'Basic salary cannot be negative.',
        ];
    }
}
