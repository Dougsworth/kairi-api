<?php

namespace App\Http\Requests;

class FlightBookRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'offerId' => ['required', 'string', 'min:4'],
            'givenName' => ['required', 'string', 'min:1'],
            'familyName' => ['required', 'string', 'min:1'],
            'email' => ['required', 'email'],
        ];
    }
}
