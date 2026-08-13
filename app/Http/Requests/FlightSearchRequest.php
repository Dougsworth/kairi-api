<?php

namespace App\Http\Requests;

class FlightSearchRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'origin' => ['required', 'string', 'size:3'],
            'destination' => ['required', 'string', 'size:3'],
            'departureDate' => ['required', 'date_format:Y-m-d'],
            'returnDate' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    public function messages(): array
    {
        return [
            'origin.size' => 'Origin must be a 3-letter airport code (e.g. JFK).',
            'destination.size' => 'Destination must be a 3-letter airport code.',
        ];
    }
}
