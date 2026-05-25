<?php

namespace App\Http\Requests\Chat;

use Illuminate\Foundation\Http\FormRequest;

class ChatMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        return [
            'session_id' => ['nullable', 'string', 'max:64'],
            'message' => ['required', 'string', 'max:4000'],
            'find_doctor' => ['sometimes', 'boolean'],
        ];
    }
}
