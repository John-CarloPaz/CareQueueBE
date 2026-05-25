<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use Illuminate\Database\Seeder;

class AppointmentSeeder extends Seeder
{
    public function run(): void
    {
        $count = (int) env('CAREQUEUE_SEED_APPOINTMENTS', 60);
        if ($count <= 0) {
            return;
        }

        $patientIds = Patient::pluck('id')->toArray();
        $doctorIds  = Doctor::pluck('id')->toArray();

        if (empty($patientIds) || empty($doctorIds)) {
            $this->command->warn('AppointmentSeeder skipped: no patients or doctors found.');
            return;
        }

        for ($i = 0; $i < $count; $i++) {
            $daysOffset = rand(-90, 30);
            $date       = now()->addDays($daysOffset)->format('Y-m-d');
            $time       = sprintf('%02d:00:00', rand(8, 16));
            $status     = $this->resolveStatus($daysOffset);

            Appointment::create([
                'patient_id'       => $patientIds[array_rand($patientIds)],
                'doctor_id'        => $doctorIds[array_rand($doctorIds)],
                'patient_type'     => fake()->randomElement(['existing', 'existing', 'walk-in']),
                'appointment_date' => $date,
                'appointment_time' => $time,
                'status'           => $status,
                'condition_notes'  => fake()->optional(0.6)->sentence(),
            ]);
        }
    }

    private function resolveStatus(int $daysOffset): string
    {
        if ($daysOffset > 0) {
            return fake()->randomElement(['pending', 'pending', 'approved']);
        }

        if ($daysOffset >= -7) {
            return fake()->randomElement(['completed', 'arrived', 'cancelled']);
        }

        return fake()->randomElement(['completed', 'completed', 'cancelled', 'arrived']);
    }
}
