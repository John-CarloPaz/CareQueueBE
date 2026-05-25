<?php

namespace App\Http\Requests\Appointments;

use Illuminate\Foundation\Http\FormRequest;

// Used exclusively by PUT /api/appointments/{id} to edit schedule and notes.
// Status changes go through AppointmentUpdateStatusRequest instead.
class AppointmentUpsertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->appointment_time && preg_match('/^\d{2}:\d{2}$/', $this->appointment_time)) {
            $this->merge(['appointment_time' => $this->appointment_time . ':00']);
        }
    }

    public function rules(): array
    {
        return [
            'doctor_id'        => ['sometimes', 'integer', 'exists:doctors,id'],
            'appointment_date' => ['sometimes', 'date'],
            'appointment_time' => ['sometimes', 'date_format:H:i:s'],
            'condition_notes'  => ['nullable', 'string', 'max:5000'],
            'note'             => ['nullable', 'string', 'max:5000'],
        ];
    }
}
