<?php

namespace App\Http\Requests\Transport;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StationStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('transport_stations')
                    ->where(fn($q) => $q->where('route_id', $this->route_id)
                        ->where('academic_year_id', $this->academic_year_id)),
            ],

            'route_id' => [
                'required',
                'exists:transport_routes,id',
            ],

            'academic_year_id' => [
                'required',
                'exists:academic_years,id',
            ],

            'pickup_time' => [
                'nullable',
                'date_format:H:i',
            ],

            'drop_time' => [
                'nullable',
                'date_format:H:i',
            ],

            'fee' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'status' => [
                'required',
                'in:active,inactive',
            ],

            'remarks' => [
                'nullable',
                'string',
                'max:255',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'This station already exists for the selected route and academic year.',
            'route_id.exists' => 'The selected route is invalid.',
            'academic_year_id.exists' => 'The selected academic year is invalid.',
            'pickup_time.date_format' => 'Pickup time must be in HH:MM format.',
            'drop_time.date_format' => 'Drop time must be in HH:MM format.',
            'fee.numeric' => 'Fee must be a valid number.',
            'fee.min' => 'Fee cannot be negative.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'station name',
            'route_id' => 'route',
            'academic_year_id' => 'academic year',
            'pickup_time' => 'pickup time',
            'drop_time' => 'drop time',
        ];
    }
}
