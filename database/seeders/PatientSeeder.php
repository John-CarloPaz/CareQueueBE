<?php

namespace Database\Seeders;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PatientSeeder extends Seeder
{
    public function run(): void
    {
        $count = (int) env('CAREQUEUE_SEED_PATIENTS', 25);
        if ($count <= 0) {
            return;
        }

        // Keep it deterministic enough to avoid collisions on reruns.
        for ($i = 1; $i <= $count; $i++) {
            $firstName = fake()->firstName();
            $lastName = fake()->lastName();

            $email = fake()->unique()->safeEmail();
            $username = Str::slug($firstName.'.'.$lastName.'.'.$i);

            $user = User::query()->firstOrCreate(
                ['email' => $email],
                [
                    'role' => 'patient',
                    'name' => $firstName.' '.$lastName,
                    'username' => $username,
                    'mobile' => fake()->optional()->e164PhoneNumber(),
                    'password_hash' => Hash::make('patient123'),
                    'is_active' => true,
                ]
            );

            // Keep the Spatie role table in sync with the legacy `role` column.
            $user->syncRoles(['patient']);

            Patient::query()->firstOrCreate(
                ['user_id' => $user->id],
                [
                    'code' => $this->generatePatientCode(),
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'middle_name' => fake()->optional()->firstName(),
                    'name_extension' => fake()->optional()->suffix(),
                    'gender' => fake()->randomElement(['Male', 'Female', 'Other']),
                    'date_of_birth' => fake()->optional()->date(),
                    'age' => fake()->optional()->numberBetween(1, 100),
                    'religion' => fake()->optional()->randomElement(['Christianity', 'Islam', 'Hinduism', 'Buddhism', 'Other']),
                    'landline' => fake()->optional()->phoneNumber(),
                    'mobile' => $user->mobile,
                    'email' => $user->email,
                ]
            );
        }
    }

    private function generatePatientCode(): string
    {
        // 20-char max in schema, keep it short and collision-resistant.
        return 'PT-'.strtoupper(Str::random(10));
    }
}
