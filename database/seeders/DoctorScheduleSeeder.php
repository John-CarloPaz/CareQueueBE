<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use Illuminate\Database\Seeder;

class DoctorScheduleSeeder extends Seeder
{
    private const TIME_SLOTS = [
        ['start_time' => '08:00:00', 'end_time' => '12:00:00'],
        ['start_time' => '13:00:00', 'end_time' => '17:00:00'],
        ['start_time' => '09:00:00', 'end_time' => '13:00:00'],
        ['start_time' => '14:00:00', 'end_time' => '18:00:00'],
    ];

    // Day patterns (0 = Sunday, 1 = Monday, ..., 6 = Saturday)
    private const DAY_PATTERNS = [
        [0, 1, 3, 5, 6],        // Sun + Mon, Wed, Fri, Sat
        [0, 2, 4, 6],           // Sun + Tue, Thu, Sat
        [0, 1, 2, 3, 4, 6],     // Sun + Mon–Thu + Sat
        [0, 3, 4, 5, 6],        // Sun + Wed–Fri + Sat
        [0, 1, 3, 6],           // Sun + Mon, Wed + Sat
        [0, 2, 4, 5, 6],        // Sun + Tue, Thu, Fri + Sat
        [0, 1, 2, 4, 5, 6],     // Sun + Mon, Tue, Thu, Fri + Sat
        [0, 1, 4, 6],           // Sun + Mon, Thu + Sat
    ];

    public function run(): void
    {
        Doctor::query()->each(function (Doctor $doctor): void {
            $slot = self::TIME_SLOTS[$doctor->id % count(self::TIME_SLOTS)];
            $days = self::DAY_PATTERNS[$doctor->id % count(self::DAY_PATTERNS)];

            foreach ($days as $day) {
                DoctorSchedule::firstOrCreate(
                    [
                        'doctor_id'   => $doctor->id,
                        'day_of_week' => $day,
                        'start_time'  => $slot['start_time'],
                    ],
                    [
                        'end_time'    => $slot['end_time'],
                        'max_patients' => 20,
                        'is_active'   => true,
                    ]
                );
            }
        });
    }
}
