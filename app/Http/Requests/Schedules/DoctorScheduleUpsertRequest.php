<?php

namespace App\Http\Requests\Schedules;

use Illuminate\Foundation\Http\FormRequest;

class DoctorScheduleUpsertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $scheduleId = $this->route('schedule')?->id;
        $doctorId   = $this->route('doctor')?->id;

        return [
            'day_of_week'  => ['required', 'integer', 'min:0', 'max:6'],
            'start_time'   => [
                'required',
                'date_format:H:i',
                'unique:doctor_schedules,start_time,' . ($scheduleId ?? 'NULL') . ',id,doctor_id,' . ($doctorId ?? 'NULL') . ',day_of_week,' . $this->input('day_of_week'),
            ],
            'end_time'     => ['required', 'date_format:H:i', 'after:start_time'],
            'max_patients' => ['required', 'integer', 'min:1', 'max:500'],
            'is_active'    => ['boolean'],
        ];
    }
}
