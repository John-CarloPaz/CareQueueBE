<?php

namespace App\Http\Requests\Prescriptions;

use Illuminate\Foundation\Http\FormRequest;

class PrescriptionUpsertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'patient_id'     => ['required', 'integer', 'exists:patients,id'],
            'appointment_id' => ['nullable', 'integer', 'exists:appointments,id'],
            'doctor_id'      => ['required', 'integer', 'exists:doctors,id'],
            'prescribed_date' => ['required', 'date'],

            // Clinical
            'diagnosis'      => ['nullable', 'string', 'max:500'],
            'allergy_notes'  => ['nullable', 'string'],
            'follow_up_date' => ['nullable', 'date', 'after_or_equal:prescribed_date'],
            'notes'          => ['nullable', 'string'],
            'status'         => ['nullable', 'string', 'in:active,dispensed,expired'],

            // Medicines — array of medicine objects (required, at least one)
            'medicines'                  => ['required', 'array', 'min:1'],
            'medicines.*.name'           => ['required', 'string', 'max:255'],
            'medicines.*.dosage'         => ['required', 'string', 'max:100'],
            'medicines.*.frequency'      => ['required', 'string', 'max:100'],
            'medicines.*.duration'       => ['nullable', 'string', 'max:100'],
            'medicines.*.route'          => ['nullable', 'string', 'max:100'],
            'medicines.*.quantity'       => ['nullable', 'integer', 'min:1'],
            'medicines.*.instructions'   => ['nullable', 'string'],

            // Vital signs (optional snapshot)
            'vital_signs'                     => ['nullable', 'array'],
            'vital_signs.blood_pressure'      => ['nullable', 'string', 'max:20'],
            'vital_signs.temperature_celsius' => ['nullable', 'numeric', 'min:30', 'max:45'],
            'vital_signs.pulse_rate'          => ['nullable', 'integer', 'min:0'],
            'vital_signs.respiratory_rate'    => ['nullable', 'integer', 'min:0'],
            'vital_signs.weight_kg'           => ['nullable', 'numeric', 'min:0'],
            'vital_signs.height_cm'           => ['nullable', 'numeric', 'min:0'],
            'vital_signs.oxygen_saturation'   => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }
}
