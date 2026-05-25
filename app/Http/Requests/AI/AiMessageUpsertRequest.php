<?php

namespace App\Http\Requests\AI;

use Illuminate\Foundation\Http\FormRequest;

class AiMessageUpsertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'conversation_id' => ['required', 'integer', 'exists:ai_conversations,id'],
            'sender' => ['required', 'in:user,assistant,system'],
            'content' => ['required', 'string'],
            'raw_payload' => ['nullable', 'array'],
        ];
    }
}
