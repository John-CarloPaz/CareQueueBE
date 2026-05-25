<?php

namespace App\Http\Requests\Catalogs;

use Illuminate\Foundation\Http\FormRequest;

class SpecializationUpsertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $specializationId = $this->route('specialization')?->id;

        return [
            'name'        => ['required', 'string', 'max:255', 'unique:specializations,name,' . ($specializationId ?? 'NULL') . ',id'],
            'description' => ['nullable', 'string'],
        ];
    }
}
