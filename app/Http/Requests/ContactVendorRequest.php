<?php

namespace App\Http\Requests;

class ContactVendorRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'contact' => ['required', 'string', 'min:5'],
            'name' => ['nullable', 'string'],
            'message' => ['nullable', 'string', 'max:1000'],
            'itineraryId' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'contact.required' => 'Leave a phone number or email so the vendor can reply.',
            'contact.min' => 'Leave a phone number or email so the vendor can reply.',
        ];
    }
}
