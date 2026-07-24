<?php

namespace App\Http\Requests\Billing;

use App\Models\StudentAcademicRecord;
use Illuminate\Foundation\Http\FormRequest;

class BillingStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'student_id' => [
                'required',
                'exists:students,id',
                function ($attribute, $value, $fail) {
                    $exists = StudentAcademicRecord::where('student_id', $value)
                        ->where('academic_year_id', $this->academic_year_id)
                        ->where('grade_id', $this->grade_id)
                        ->where('section_id', $this->section_id)
                        ->exists();
                    if (!$exists) {
                        $fail('Student is not enrolled in the selected grade/section for this academic year.');
                    }
                },
            ],
            'academic_year_id' => 'required|exists:academic_years,id',
            'grade_id' => 'required|exists:grades,id',
            'section_id' => 'required|exists:sections,id',
            'payment_method' => 'required|in:cash,bank,online',
            'from_miti' => ['required', 'string', 'regex:/^\d{4}-\d{2}-\d{2}$/'],
            'to_miti' => [
                'required',
                'string',
                'regex:/^\d{4}-\d{2}-\d{2}$/',
                function ($attribute, $value, $fail) {
                    if ($this->from_miti && $value < $this->from_miti) {
                        $fail('"To Miti" must be the same as or after "From Miti".');
                    }
                },
            ],
            'items' => 'present|array',
            'perv_due_amt' => 'nullable|numeric|min:0',
            'items.*.fee_due_item_id' => 'required_without:items.*.fee_assignment_id|exists:fee_due_items,id',
            'items.*.fee_assignment_id' => 'nullable|exists:fee_assignments,id',
            'items.*.billing_year' => 'required_without:items.*.fee_due_item_id|integer|min:2080|max:2099',
            'items.*.billing_month' => 'required_without:items.*.fee_due_item_id|integer|min:1|max:12',
            'items.*.amount_paid' => 'required|numeric|min:0',
            'items.*.is_prev_due' => 'nullable|boolean',
            'discount_amount' => 'nullable|numeric|min:0',
            'reference_no' => 'nullable|string|max:255',
            'remarks' => 'nullable|string',
        ];

        if ((float) ($this->input('discount_amount', 0)) > 0) {
            $rules['discount_reason'] = 'required|string';
        } else {
            $rules['discount_reason'] = 'nullable|string';
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'items.*.fee_due_item_id.required_without' => 'Each item must have a fee_due_item_id or fee_assignment_id.',
            'from_miti.required' => 'Billing period start date (BS) is required.',
            'to_miti.required' => 'Billing period end date (BS) is required.',
        ];
    }
}
