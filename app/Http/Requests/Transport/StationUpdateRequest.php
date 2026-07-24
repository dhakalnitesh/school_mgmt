<?php

namespace App\Http\Requests\Transport;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StationUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }


    public function rules(): array
{
    $station = $this->route('stations');
    $stationId = $station?->id;

    return [
        'name' => [
            'required',
            'string',
            'max:255',
            Rule::unique('transport_stations', 'name')
                ->where(fn ($q) => $q->where('route_id', $this->route_id)
                    ->where('academic_year_id', $this->academic_year_id))
                ->ignore($stationId),
        ],

        'route_id' => [
            'required',
            'exists:transport_routes,id',
        ],

        'academic_year_id' => ['required', 'exists:academic_years,id'],
        'pickup_time' => ['nullable', 'date_format:H:i'],
        'drop_time' => ['nullable', 'date_format:H:i'],
        'fee' => ['nullable', 'numeric', 'min:0'],
        'status' => ['required', 'in:active,inactive'],
        'remarks' => ['nullable', 'string', 'max:255'],
    ];
}

public function messages(): array
{
    return [
        'name.unique' => 'The station already exists for this route and academic year.',
    ];
}
}
