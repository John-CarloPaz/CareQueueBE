<?php

namespace Database\Seeders;

use App\Models\Hospital;
use Illuminate\Database\Seeder;

class HospitalSeeder extends Seeder
{
    public function run(): void
    {
        $hospitals = [
            [
                'name'     => 'Angeles University Foundation Medical Center',
                'type'     => 'Private',
                'phone'    => '045-888-8691',
                'email'    => 'info@auf.edu.ph',
                'website'  => 'https://auf.edu.ph',
                'street'   => 'MacArthur Highway',
                'barangay' => 'Salapungan',
                'city'     => 'Angeles City',
                'province' => 'Pampanga',
                'zip_code' => '2009',
            ],
            [
                'name'     => 'Sacred Heart Medical Center',
                'type'     => 'Private',
                'phone'    => '045-625-4506',
                'email'    => 'info@sacredheart-angeles.com',
                'website'  => 'https://sacredheart-angeles.com',
                'street'   => 'Sto. Rosario Street',
                'barangay' => 'Sto. Rosario',
                'city'     => 'Angeles City',
                'province' => 'Pampanga',
                'zip_code' => '2009',
            ],
            [
                'name'     => 'Dr. Amando L. Garcia Medical Center',
                'type'     => 'Government',
                'phone'    => '045-322-2409',
                'email'    => 'dalgmc@doh.gov.ph',
                'website'  => null,
                'street'   => 'Olongapo-Gapan Road',
                'barangay' => 'Pandan',
                'city'     => 'Angeles City',
                'province' => 'Pampanga',
                'zip_code' => '2009',
            ],
            [
                'name'     => 'Angeles Medical Center Inc.',
                'type'     => 'Private',
                'phone'    => '045-888-2040',
                'email'    => 'info@angelesmedicalcenter.com',
                'website'  => 'https://angelesmedicalcenter.com',
                'street'   => 'Sto. Rosario Street',
                'barangay' => 'Sto. Rosario',
                'city'     => 'Angeles City',
                'province' => 'Pampanga',
                'zip_code' => '2009',
            ],
            [
                'name'     => 'St. Catherine of Alexandria Foundation and Medical Center Inc.',
                'type'     => 'Private',
                'phone'    => '045-625-0721',
                'email'    => 'info@stcatherinemedical.com',
                'website'  => null,
                'street'   => 'Del Pilar Street',
                'barangay' => 'Poblacion',
                'city'     => 'Angeles City',
                'province' => 'Pampanga',
                'zip_code' => '2009',
            ],
        ];

        foreach ($hospitals as $data) {
            Hospital::firstOrCreate(['name' => $data['name']], $data);
        }
    }
}
