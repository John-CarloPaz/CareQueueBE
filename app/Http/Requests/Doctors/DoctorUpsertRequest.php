<?php

namespace App\Http\Requests\Doctors;

use Illuminate\Foundation\Http\FormRequest;

class DoctorUpsertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $doctorId = $this->route('doctor')?->id;

        return [
            'user_id' => ['nullable', 'integer', 'exists:users,id', 'unique:doctors,user_id,' . ($doctorId ?? 'NULL') . ',id'],
            'code' => ['required', 'string', 'max:20', 'unique:doctors,code,' . ($doctorId ?? 'NULL') . ',id'],

            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'name_extension' => ['nullable', 'string', 'max:255'],

            'gender' => ['required', 'in:Male,Female,Other'],
            'date_of_birth' => ['nullable', 'date'],
            'religion' => ['nullable', 'string', 'max:255'],
            'civil_status' => ['nullable', 'in:Single,Married,Widowed,Separated'],

            'landline' => ['nullable', 'string', 'max:50'],
            'mobile' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],

            'specialization_id' => ['nullable', 'integer', 'exists:specializations,id'],
            'sub_specialization' => ['nullable', 'string', 'max:255'],

            'hospital_id' => ['required', 'integer', 'exists:hospitals,id'],
            'office_id' => ['required', 'integer', 'exists:offices,id'],

            'license_number' => ['nullable', 'string', 'max:255'],
            'years_experience' => ['nullable', 'integer', 'min:0', 'max:100'],
            'medical_school' => ['nullable', 'string', 'max:255'],

            'status' => ['nullable', 'in:IN,OUT'],
            'photo_url' => ['nullable', 'string', 'max:2048'],
        ];
    }
}
