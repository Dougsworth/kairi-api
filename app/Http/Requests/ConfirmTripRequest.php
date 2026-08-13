<?php

namespace App\Http\Requests;

class ConfirmTripRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'itineraryId' => ['required', 'string', 'min:3'],
            'passengerName' => ['nullable', 'string', 'min:2'],
            'email' => ['nullable', 'email'],
            'origin' => ['nullable', 'string', 'size:3'],
        ];
    }

    /** The demo flow works with no passenger details at all. */
    public function passengerName(): string
    {
        return $this->input('passengerName') ?: 'Kairi Traveller';
    }

    public function email(): string
    {
        return $this->input('email') ?: 'demo@kairi.app';
    }

    public function origin(): string
    {
        return strtoupper($this->input('origin') ?: 'JFK');
    }
}
