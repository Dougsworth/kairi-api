<?php

namespace App\Http\Requests;

class ChatRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'min:1', 'max:2000'],
            'history' => ['nullable', 'array', 'max:30'],
            'history.*.role' => ['required', 'in:user,kairi'],
            'history.*.text' => ['required', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'message.required' => 'Say something to Kairi first.',
            'message.min' => 'Say something to Kairi first.',
        ];
    }
}
