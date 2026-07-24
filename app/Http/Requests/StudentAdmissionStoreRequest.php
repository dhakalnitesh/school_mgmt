<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentAdmissionStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Student basic info
            'name' => ['required', 'string', 'max:255'],

            // it cause a error when  tried to create student from multiple tab or devices
            // 'student_code' => ['required', 'string', 'max:50', 'unique:students,student_code'],
            // 'registration_no' => ['required', 'string', 'max:50', 'unique:students,registration_no'],
            'gender' => ['nullable', Rule::in(['male', 'female', 'other'])],
            'date_of_birth' => ['nullable', 'date'],
            'dob_bs' => ['nullable', 'string'],

            'emis_id' => ['nullable', 'string', 'max:50'],

            // files
            'photo' => ['nullable', 'image', 'max:2048'],
            'document' => ['nullable', 'file', 'max:5120'],
            'citizenship_birth_certificate' => ['nullable', 'file', 'max:5120'],

            // type & category
            'student_type_id' => ['nullable', 'exists:student_types,id'],
            'student_category_id' => ['nullable', 'exists:student_categories,id'],

            // address
            'province_id' => ['nullable', 'exists:provinces,id'],
            'district_id' => ['nullable', 'exists:districts,id'],
            'municipal_id' => ['nullable', 'exists:municipals,id'],
            'ward' => ['nullable', 'string', 'max:10'],
            'tole' => ['nullable', 'string', 'max:255'],

            // current address
            'cu_province_id' => ['nullable', 'exists:provinces,id'],
            'cu_district_id' => ['nullable', 'exists:districts,id'],
            'cu_municipal_id' => ['nullable', 'exists:municipals,id'],
            'cu_ward' => ['nullable', 'string', 'max:10'],
            'cu_tole' => ['nullable', 'string', 'max:255'],

            // login user
            'username' => ['required', 'string', 'max:50', 'unique:users,name'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],

            // parents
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

            // academic
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'grade_id' => ['required', 'exists:grades,id'],
            'section_id' => ['nullable', 'exists:sections,id'],
            'roll_no' => ['nullable', 'string', 'max:50'],
            'admission_date' => ['nullable', 'date'],
            'status' => ['nullable', Rule::in(['active','promoted','transferred','graduated','inactive','dropped'])],
            'remarks' => ['nullable', 'string'],

            // previous school
            'has_previous_school' => ['nullable', 'boolean'],
            'previous_school' => ['nullable', 'string', 'max:255'],
            'last_class' => ['nullable', 'string', 'max:50'],
            'gpa' => ['nullable', 'numeric', 'between:0,4'],
            'school_address' => ['nullable', 'string', 'max:255'],
            'gradesheet' => ['nullable', 'file', 'max:5120'],
            'transfer_certificate' => ['nullable', 'file', 'max:5120'],

            // transport
            'has_transport' => ['nullable', 'boolean'],
            'route_id' => ['required_if:has_transport,true', 'exists:transport_routes,id'],
            'station_id' => ['required_if:has_transport,true', 'exists:transport_stations,id'],
            'station_name' => ['nullable', 'string', 'max:255'],
            'pick_up_time' => ['nullable', 'string'],
            'drop_time' => ['nullable', 'string'],
            'effective_from_bs' => ['required_if:has_transport,true', 'string'],
            'effective_to_bs' => ['nullable', 'string'],

        ];
    }

//     public function messages(): array
//     {
//         return [
//             'student_code.required' => 'Student code is required.',
//             'student_code.unique' => 'This student code already exists.',

//             'registration_no.unique' => 'Registration number must be unique.',
// 'username.required'=>'Username is required',
//             'email.email' => 'Please provide a valid email address.',
//             'password.confirmed' => 'Password confirmation does not match.',
//             'password.min' => 'Password must be at least 8 characters.',

//             'academic_year_id.required' => 'Academic year is required.',
//             'grade_id.required' => 'Grade is required.',
//         ];
//     }
}