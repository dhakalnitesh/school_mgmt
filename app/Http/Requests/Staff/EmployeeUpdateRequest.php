<?php

namespace App\Http\Requests\Staff;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $employeeId = $this->route('staff');

        return [
            'employee_code' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('staff', 'employee_code')->ignore($employeeId),
            ],

            'name' => ['required', 'string', 'max:255'],

            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('staff', 'email')->ignore($employeeId),
            ],

            'phone' => ['nullable', 'string', 'max:20'],

            'id_card' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('staff', 'id_card')->ignore($employeeId),
            ],

            'date_of_birth' => ['nullable', 'string'],

            'gender' => ['nullable', Rule::in(['male', 'female', 'other'])],

            'province_id' => ['nullable', 'exists:provinces,id'],
            'district_id' => ['nullable', 'exists:districts,id'],
            'municipal_id' => ['nullable', 'exists:municipals,id'],

            'ward' => ['nullable', 'string', 'max:255'],
            'tole' => ['nullable', 'string', 'max:255'],

            'position' => ['required', 'string', 'max:255'],

            'department' => ['nullable', 'string', 'max:255'],

            'joining_date' => ['nullable', 'string'],

            'end_date' => ['nullable', 'string'],

            'employment_type' => [
                'required',
                Rule::in(['full_time', 'part_time', 'contract', 'temporary']),
            ],

            'basic_salary' => ['nullable', 'numeric', 'min:0'],

            'status' => [
                'required',
                Rule::in([
                    'pending',
                    'active',
                    'inactive',
                    'resigned',
                    'terminated',
                    'retired',
                    'suspended',
                    'vacation',
                ]),
            ],

            'remarks' => ['nullable', 'string'],

            'passport_photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'citizenship_front_photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'citizenship_back_photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'police_verification_certificate' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'character_certificate' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'resume_cv' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
            'secondary_marksheet' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'higher_secondary_marksheet' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'bachelor_certificate' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'master_certificate' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'experience_certificate' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'appointment_letter' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'contract_document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'medical_certificate' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'training_certificate' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'driving_license' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'pan_card' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'bank_document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'employee_code.unique' => 'This employee code is already taken.',

            'name.required' => 'Employee name is required.',

            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'This email is already registered.',

            'phone.max' => 'Phone number must not exceed 20 characters.',

            'id_card.unique' => 'This ID card number already exists.',

            'date_of_birth.date' => 'Date of birth must be a valid date.',

            'gender.in' => 'Gender must be male, female, or other.',

            'province_id.exists' => 'Selected province is invalid.',
            'district_id.exists' => 'Selected district is invalid.',
            'municipal_id.exists' => 'Selected municipality is invalid.',

            'position.required' => 'Position is required.',

            'employment_type.required' => 'Employment type is required.',
            'employment_type.in' => 'Invalid employment type selected.',

            'basic_salary.numeric' => 'Basic salary must be a number.',
            'basic_salary.min' => 'Basic salary cannot be negative.',

            'status.required' => 'Status is required.',
            'status.in' => 'Invalid status selected.',

            'passport_photo.mimes' => 'Passport photo must be jpg, jpeg, png or webp format.',
            'passport_photo.max' => 'Passport photo must not exceed 5MB.',

            'resume_cv.mimes' => 'CV must be pdf, doc, or docx format.',
            'resume_cv.max' => 'CV must not exceed 10MB.',

            'bank_document.max' => 'Bank document must not exceed 5MB.',
        ];
    }
}