<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\Office;
use App\Models\Specialization;
use Illuminate\Database\Seeder;

class DoctorSeeder extends Seeder
{
    private const HOSPITAL_MAP = [
        'ANGELES MEDICAL CENTER'                                        => 'Angeles Medical Center Inc.',
        'ANGELES UNIVERSITY FOUNDATION'                                 => 'Angeles University Foundation Medical Center',
        'SACRED HEART MEDICAL CENTER'                                   => 'Sacred Heart Medical Center',
        'ST. CATHERINE OF ALEXANDRIA FOUNDATION AND MEDICAL CENTER'    => 'St. Catherine of Alexandria Foundation and Medical Center Inc.',
    ];

    public function run(): void
    {
        $dataFiles = [
            database_path('data/doctors_amc_NEW_ONLY.json'),
            database_path('data/doctors_auf_COMPLETE.json'),
            database_path('data/doctors_sacred_heart_import.json'),
            database_path('data/doctors_st_catherine_import.json'),
        ];

        $hospitals        = Hospital::pluck('id', 'name');
        $specializationIds = [];
        $officeIds        = [];

        foreach ($dataFiles as $file) {
            $records = json_decode(file_get_contents($file), true);

            foreach ($records as $data) {
                $hospitalName = self::HOSPITAL_MAP[$data['hospital']] ?? null;

                if (! $hospitalName || ! isset($hospitals[$hospitalName])) {
                    continue;
                }

                $hospitalId = $hospitals[$hospitalName];

                $specName = $this->toProperCase($data['specialization']);
                if (! isset($specializationIds[$specName])) {
                    $specializationIds[$specName] = Specialization::firstOrCreate(['name' => $specName])->id;
                }

                $officeName = $data['office'];
                if (! isset($officeIds[$officeName])) {
                    $officeIds[$officeName] = Office::firstOrCreate(['name' => $officeName])->id;
                }

                $firstName = $this->toProperCase($data['first_name']);
                $lastName  = $this->toProperCase($data['last_name']);

                // Use a deterministic temp code so firstOrCreate doesn't collide on the unique `code` column.
                $tempCode = 'TMP-' . strtoupper(substr(md5($firstName . $lastName . $hospitalId), 0, 12));

                $doctor = Doctor::firstOrCreate(
                    ['first_name' => $firstName, 'last_name' => $lastName, 'hospital_id' => $hospitalId],
                    [
                        'code'              => $tempCode,
                        'gender'            => $data['gender'],
                        'mobile'            => $data['mobile'],
                        'specialization_id' => $specializationIds[$specName],
                        'office_id'         => $officeIds[$officeName],
                        'status'            => $data['status'],
                    ]
                );

                // Replace temp code with ID-based code after first creation.
                if ($doctor->wasRecentlyCreated) {
                    $doctor->update(['code' => 'DR-' . str_pad($doctor->id, 5, '0', STR_PAD_LEFT)]);
                }
            }
        }
    }

    private function toProperCase(string $name): string
    {
        return ucwords(mb_strtolower($name), " \t\r\n\f\v-.");
    }
}
