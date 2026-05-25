<?php

namespace App\Http\Requests\SmsBlasts;

use Illuminate\Foundation\Http\FormRequest;

class SmsBlastUpsertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sender' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string'],
            'recipient_count' => ['required', 'integer', 'min:0'],
            'sent_count' => ['required', 'integer', 'min:0'],
            'failed_count' => ['required', 'integer', 'min:0'],
            'status' => ['required', 'in:sent,scheduled,failed'],
            'scheduled_at' => ['nullable', 'date'],
            'sent_at' => ['nullable', 'date'],
        ];
    }
}
