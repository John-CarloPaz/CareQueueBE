<?php

namespace App\Http\Requests\Appointments;

use App\Models\Patient;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

class AppointmentStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Normalize H:i → H:i:s so the validation rule stays consistent.
        if ($this->appointment_time && preg_match('/^\d{2}:\d{2}$/', $this->appointment_time)) {
            $this->merge(['appointment_time' => $this->appointment_time . ':00']);
        }
    }

    public function rules(): array
    {
        return [
            // ── Doctor ───────────────────────────────────────────────────────
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],

            // ── Patient link (existing) or walk-in (null) ────────────────────
            'patient_id'     => ['nullable', 'integer', 'exists:patients,id'],
            'patient_type'   => ['nullable', 'in:existing,new'],

            // ── Patient demographics (always required so we can create a
            //    patient record for walk-ins) ──────────────────────────────────
            'first_name'     => ['required', 'string', 'max:100'],
            'last_name'      => ['required', 'string', 'max:100'],
            'middle_name'    => ['nullable', 'string', 'max:100'],
            'name_extension' => ['nullable', 'string', 'max:20'],
            'gender'         => ['nullable', 'in:Male,Female,Other'],
            'date_of_birth'  => ['nullable', 'date'],
            'age'            => ['nullable', 'integer', 'min:0', 'max:150'],
            'religion'       => ['nullable', 'string', 'max:100'],
            'landline'       => ['nullable', 'string', 'max:20'],
            'mobile'         => ['nullable', 'string', 'max:20'],
            'email'          => ['nullable', 'email', 'max:255'],

            // ── Guardian contact (required for minors) ─────────────────────
            'guardian_mobile' => ['nullable', 'string', 'max:20'],
            'guardian_email'  => ['nullable', 'email', 'max:255'],

            // ── Schedule ─────────────────────────────────────────────────────
            'appointment_date' => ['required', 'date'],
            'appointment_time' => ['required', 'date_format:H:i:s'],

            // ── Notes ────────────────────────────────────────────────────────
            'condition_notes' => ['nullable', 'string', 'max:5000'],
            'note'            => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $age = $this->resolvePatientAge();
            if (is_null($age)) {
                return;
            }

            if ($age < 17 && ! ($this->filled('guardian_mobile') || $this->filled('guardian_email'))) {
                $validator->errors()->add('guardian_contact', 'Guardian contact number or email is required for patients under 17.');
            }
        });
    }

    private function resolvePatientAge(): ?int
    {
        $age = $this->input('age');
        if (! is_null($age) && is_numeric($age)) {
            return (int) $age;
        }

        if ($this->filled('patient_id')) {
            $patient = Patient::query()->find((int) $this->input('patient_id'));
            if ($patient) {
                if (! is_null($patient->age)) {
                    return (int) $patient->age;
                }

                if ($patient->date_of_birth) {
                    try {
                        return CarbonImmutable::parse($patient->date_of_birth)->age;
                    } catch (\Throwable) {
                        // ignore
                    }
                }
            }
        }

        if ($this->filled('date_of_birth')) {
            try {
                return CarbonImmutable::parse((string) $this->input('date_of_birth'))->age;
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }
}
