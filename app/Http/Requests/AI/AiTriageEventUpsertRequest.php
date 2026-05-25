<?php

namespace App\Http\Requests\AI;

use Illuminate\Foundation\Http\FormRequest;

class AiTriageEventUpsertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'symptoms' => ['required', 'array'],
            'predicted_specialization_id' => ['nullable', 'integer', 'exists:specializations,id'],
            'confidence' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'recommended_doctor_ids' => ['nullable', 'array'],
        ];
    }
}
