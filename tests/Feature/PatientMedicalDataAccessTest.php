<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\Office;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\Specialization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PatientMedicalDataAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        if (! in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('pdo_sqlite is not available in this environment.');
        }

        parent::setUp();
    }

    public function test_patient_can_only_list_their_own_appointments(): void
    {
        [$doctor] = $this->seedDoctorContext();

        $userA = User::factory()->create(['role' => 'patient']);
        $patientA = Patient::query()->create([
            'user_id' => $userA->id,
            'code' => 'PAT-00001',
            'first_name' => 'Pat',
            'last_name' => 'One',
        ]);

        $userB = User::factory()->create(['role' => 'patient']);
        $patientB = Patient::query()->create([
            'user_id' => $userB->id,
            'code' => 'PAT-00002',
            'first_name' => 'Pat',
            'last_name' => 'Two',
        ]);

        Appointment::query()->create([
            'patient_id' => $patientA->id,
            'patient_type' => 'existing',
            'doctor_id' => $doctor->id,
            'appointment_date' => '2026-05-19',
            'appointment_time' => '09:00',
            'status' => 'pending',
        ]);

        Appointment::query()->create([
            'patient_id' => $patientB->id,
            'patient_type' => 'existing',
            'doctor_id' => $doctor->id,
            'appointment_date' => '2026-05-19',
            'appointment_time' => '10:00',
            'status' => 'pending',
        ]);

        Sanctum::actingAs($userA);

        $resp = $this->getJson('/api/appointments');
        $resp->assertOk();

        $resp->assertJsonCount(1);
        $resp->assertJsonPath('0.patient_id', $patientA->id);
    }

    public function test_patient_can_only_view_their_own_appointment(): void
    {
        [$doctor] = $this->seedDoctorContext();

        $userA = User::factory()->create(['role' => 'patient']);
        $patientA = Patient::query()->create([
            'user_id' => $userA->id,
            'code' => 'PAT-00001',
            'first_name' => 'Pat',
            'last_name' => 'One',
        ]);

        $userB = User::factory()->create(['role' => 'patient']);
        $patientB = Patient::query()->create([
            'user_id' => $userB->id,
            'code' => 'PAT-00002',
            'first_name' => 'Pat',
            'last_name' => 'Two',
        ]);

        $own = Appointment::query()->create([
            'patient_id' => $patientA->id,
            'patient_type' => 'existing',
            'doctor_id' => $doctor->id,
            'appointment_date' => '2026-05-19',
            'appointment_time' => '09:00',
            'status' => 'pending',
        ]);

        $other = Appointment::query()->create([
            'patient_id' => $patientB->id,
            'patient_type' => 'existing',
            'doctor_id' => $doctor->id,
            'appointment_date' => '2026-05-19',
            'appointment_time' => '10:00',
            'status' => 'pending',
        ]);

        Sanctum::actingAs($userA);

        $this->getJson('/api/appointments/'.$own->id)->assertOk();
        $this->getJson('/api/appointments/'.$other->id)->assertStatus(403);
    }

    public function test_patient_can_only_list_their_own_prescriptions(): void
    {
        [$doctor] = $this->seedDoctorContext();

        $userA = User::factory()->create(['role' => 'patient']);
        $patientA = Patient::query()->create([
            'user_id' => $userA->id,
            'code' => 'PAT-00001',
            'first_name' => 'Pat',
            'last_name' => 'One',
        ]);

        $userB = User::factory()->create(['role' => 'patient']);
        $patientB = Patient::query()->create([
            'user_id' => $userB->id,
            'code' => 'PAT-00002',
            'first_name' => 'Pat',
            'last_name' => 'Two',
        ]);

        Prescription::query()->create([
            'patient_id' => $patientA->id,
            'doctor_id' => $doctor->id,
            'appointment_id' => null,
            'prescribed_date' => '2026-05-19',
            'diagnosis' => 'Test diagnosis A',
            'medicines' => [
                ['name' => 'Medicine A', 'dosage' => '10mg', 'frequency' => 'Once daily'],
            ],
            'status' => 'active',
        ]);

        Prescription::query()->create([
            'patient_id' => $patientB->id,
            'doctor_id' => $doctor->id,
            'appointment_id' => null,
            'prescribed_date' => '2026-05-19',
            'diagnosis' => 'Test diagnosis B',
            'medicines' => [
                ['name' => 'Medicine B', 'dosage' => '20mg', 'frequency' => 'Twice daily'],
            ],
            'status' => 'active',
        ]);

        Sanctum::actingAs($userA);

        $resp = $this->getJson('/api/prescriptions');
        $resp->assertOk();

        $resp->assertJsonCount(1, 'data');
        $resp->assertJsonPath('data.0.patient_id', $patientA->id);
    }

    public function test_patient_can_only_view_their_own_prescription(): void
    {
        [$doctor] = $this->seedDoctorContext();

        $userA = User::factory()->create(['role' => 'patient']);
        $patientA = Patient::query()->create([
            'user_id' => $userA->id,
            'code' => 'PAT-00001',
            'first_name' => 'Pat',
            'last_name' => 'One',
        ]);

        $userB = User::factory()->create(['role' => 'patient']);
        $patientB = Patient::query()->create([
            'user_id' => $userB->id,
            'code' => 'PAT-00002',
            'first_name' => 'Pat',
            'last_name' => 'Two',
        ]);

        $own = Prescription::query()->create([
            'patient_id' => $patientA->id,
            'doctor_id' => $doctor->id,
            'appointment_id' => null,
            'prescribed_date' => '2026-05-19',
            'diagnosis' => 'Test diagnosis A',
            'medicines' => [
                ['name' => 'Medicine A', 'dosage' => '10mg', 'frequency' => 'Once daily'],
            ],
            'status' => 'active',
        ]);

        $other = Prescription::query()->create([
            'patient_id' => $patientB->id,
            'doctor_id' => $doctor->id,
            'appointment_id' => null,
            'prescribed_date' => '2026-05-19',
            'diagnosis' => 'Test diagnosis B',
            'medicines' => [
                ['name' => 'Medicine B', 'dosage' => '20mg', 'frequency' => 'Twice daily'],
            ],
            'status' => 'active',
        ]);

        Sanctum::actingAs($userA);

        $this->getJson('/api/prescriptions/'.$own->id)->assertOk();
        $this->getJson('/api/prescriptions/'.$other->id)->assertStatus(403);
    }

    /**
     * @return array{0: Doctor}
     */
    private function seedDoctorContext(): array
    {
        $hospital = Hospital::query()->create(['name' => 'Test Hospital']);
        $office = Office::query()->create(['name' => 'Test Office']);
        $specialization = Specialization::query()->create(['name' => 'Cardiology']);

        $doctor = Doctor::query()->create([
            'code' => 'DR-00001',
            'first_name' => 'Doc',
            'last_name' => 'Tor',
            'gender' => 'Other',
            'specialization_id' => $specialization->id,
            'hospital_id' => $hospital->id,
            'office_id' => $office->id,
            'status' => 'IN',
        ]);

        return [$doctor];
    }
}
