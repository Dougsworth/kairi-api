<?php

namespace App\Http\Requests;

use Illuminate\Validation\Validator;

class PlanRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'url' => ['nullable', 'string', 'min:8'],
            'interests' => ['nullable', 'string', 'min:3', 'max:2000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (! $this->filled('url') && ! $this->filled('interests')) {
                    $validator->errors()->add('url', 'Send a reel url, or interests text from the Kairi chat.');
                }
            },
        ];
    }
}
