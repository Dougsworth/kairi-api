<?php

namespace App\Http\Requests;

class ExtractRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'url' => ['required', 'string', 'min:8'],
        ];
    }

    public function messages(): array
    {
        return [
            'url.required' => 'Paste a link first.',
            'url.min' => 'Paste a link first.',
        ];
    }
}
