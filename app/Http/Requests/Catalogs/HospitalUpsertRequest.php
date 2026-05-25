<?php

namespace App\Http\Requests\Catalogs;

use Illuminate\Foundation\Http\FormRequest;

class HospitalUpsertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $hospitalId = $this->route('hospital')?->id;

        return [
            'name'     => ['required', 'string', 'max:255', 'unique:hospitals,name,' . ($hospitalId ?? 'NULL') . ',id'],
            'street'   => ['nullable', 'string', 'max:255'],
            'barangay' => ['nullable', 'string', 'max:255'],
            'city'     => ['nullable', 'string', 'max:255'],
            'province' => ['nullable', 'string', 'max:255'],
            'zip_code' => ['nullable', 'string', 'max:10'],
            'phone'    => ['nullable', 'string', 'max:30'],
            'email'    => ['nullable', 'email', 'max:255'],
            'website'  => ['nullable', 'url', 'max:255'],
            'type'     => ['required', 'in:Public,Private,Government'],
        ];
    }
}
