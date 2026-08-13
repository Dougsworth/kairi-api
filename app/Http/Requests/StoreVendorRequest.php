<?php

namespace App\Http\Requests;

use App\Enums\VendorType;
use Illuminate\Validation\Rule;

class StoreVendorRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2'],
            // Rule::in rather than Rule::enum so the allowed trades show up in
            // the generated spec; the model casts the value to VendorType.
            'type' => ['required', Rule::in(VendorType::values())],
            'specialty' => ['required', 'string', 'min:2'],
            'parish' => ['required', 'string', 'min:2'],
            'bio' => ['required', 'string', 'min:10'],
            'priceFrom' => ['nullable', 'numeric', 'gt:0'],
            'whatsapp' => ['nullable', 'string'],
            'instagram' => ['nullable', 'string'],
            'avatar' => ['nullable', 'url'],
        ];
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator): never
    {
        // Vendor sign-up errors name the field, so the dashboard can highlight it.
        $field = array_key_first($validator->errors()->messages());

        throw new \Illuminate\Http\Exceptions\HttpResponseException(
            response()->json(['error' => "{$field}: {$validator->errors()->first()}"], 400)
        );
    }
}
