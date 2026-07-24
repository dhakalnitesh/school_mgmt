<?php

namespace App\Http\Requests\Transport;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VehicleStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'vehicle_number' => [
                'required',
                'string',
                'max:50',
                'unique:vehicles,vehicle_number',
            ],

            'vehicle_type' => [
                'required',
                'in:Bus,Van,Micro Bus,Car',
            ],

            'seat_capacity' => [
                'required',
                'integer',
                'min:1',
            ],

            'driver_id' => [
                'nullable',
                'exists:staff,id',
                Rule::unique('vehicles', 'driver_id')->whereNotNull('driver_id'),
            ],

            'conductor_id' => [
                'nullable',
                'exists:staff,id',
                'different:driver_id',
                Rule::unique('vehicles', 'conductor_id')->whereNotNull('conductor_id'),
            ],

            'status' => [
                'required',
                'in:active,inactive,maintenance',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'driver_id.unique' =>
                'This driver is already assigned to another vehicle.',

            'conductor_id.unique' =>
                'This conductor is already assigned to another vehicle.',

            'conductor_id.different' =>
                'Driver and conductor cannot be the same employee.',

            'vehicle_number.unique' =>
                'This vehicle number already exists.',
        ];
    }
}