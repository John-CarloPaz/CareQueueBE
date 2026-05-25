<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AppointmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $patient = $this->patient;
        $doctor  = $this->doctor;

        return [
            'id'             => $this->id,
            'appointment_id' => $this->code,
            'patient_id'     => $this->patient_id,
            'doctor_id'      => $this->doctor_id,
            'patient_type'   => $this->patient_type,

            // ── Patient demographics ──────────────────────────────────────────
            'first_name'     => $patient?->first_name,
            'last_name'      => $patient?->last_name,
            'middle_name'    => $patient?->middle_name,
            'name_extension' => $patient?->name_extension,
            'gender'         => $patient?->gender,
            'date_of_birth'  => $patient?->date_of_birth?->toDateString(),
            'age'            => $patient?->age,
            'religion'       => $patient?->religion,
            'landline'       => $patient?->landline,
            'mobile'         => $patient?->mobile,
            'email'          => $patient?->email,

            // ── Doctor display name ───────────────────────────────────────────
            // Stored as a FK; returned as a formatted string for display.
            'doctor' => $doctor
                ? 'Dr. ' . trim($doctor->first_name . ' ' . $doctor->last_name)
                : null,

            // ── Schedule ─────────────────────────────────────────────────────
            'appointment_date' => $this->appointment_date?->toDateString(),
            'appointment_time' => $this->appointment_time,

            // ── Clinical notes ────────────────────────────────────────────────
            'condition_notes' => $this->condition_notes,
            'note'            => $this->note,

            // ── Guardian contact (required for minors) ───────────────────────
            'guardian_mobile' => $this->guardian_mobile,
            'guardian_email'  => $this->guardian_email,

            // ── Lifecycle ─────────────────────────────────────────────────────
            'status'     => $this->status,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
