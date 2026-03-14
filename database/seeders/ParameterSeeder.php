<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Parameter;
use App\Models\Cerobong;

class ParameterSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // ==================================================
        // SEEDER: Parameters (Emision Parameters)
        // ==================================================
        // KONSEP: Buat sample data parameter untuk setiap cerobong
        // Parameter ini harus sama dengan yang ada di PostgreSQL qdb
        // ==================================================

        // Ambil cerobong yang sudah dibuat
        // NOTE: Gunakan 'code' bukan 'stack_id' karena stack_id adalah VARCHAR
        $cerobong1 = Cerobong::where('code', 'CB001')->first();
        $cerobong2 = Cerobong::where('code', 'CB002')->first();

        // Definisi parameter untuk semua cerobong
        // KONSEP: Setiap cerobong memantau parameter yang sama
        $parameters = [
            [
                'code' => 'SO2',
                'name' => 'Sulfur Dioxide',
                'threshold' => 550.00,
                'unit' => 'mg/Nm³',
                'formula' => null,
                'status' => 'active',
            ],
            [
                'code' => 'NOx',
                'name' => 'Nitrogen Oxides',
                'threshold' => 400.00,
                'unit' => 'mg/Nm³',
                'formula' => null,
                'status' => 'active',
            ],
            [
                'code' => 'O2',
                'name' => 'Oxygen',
                'threshold' => 20.00,
                'unit' => '%',
                'formula' => null,
                'status' => 'active',
            ],
            [
                'code' => 'PM',
                'name' => 'Particulate Matter',
                'threshold' => 150.00,
                'unit' => 'mg/Nm³',
                'formula' => null,
                'status' => 'active',
            ],
            [
                'code' => 'Hg',
                'name' => 'Mercury',
                'threshold' => 0.03,
                'unit' => 'mg/Nm³',
                'formula' => null,
                'status' => 'active',
            ],
            [
                'code' => 'CO2',
                'name' => 'Carbon Dioxide',
                'threshold' => 15.00,
                'unit' => '%',
                'formula' => null,
                'status' => 'active',
            ],
            [
                'code' => 'Laju_alir',
                'name' => 'Flow Rate',
                'threshold' => 200.00,
                'unit' => 'm³/s',
                'formula' => null,
                'status' => 'active',
            ],
            [
                'code' => 'NO',
                'name' => 'Nitric Oxide',
                'threshold' => 300.00,
                'unit' => 'mg/Nm³',
                'formula' => null,
                'status' => 'active',
            ],
            [
                'code' => 'NO2',
                'name' => 'Nitrogen Dioxide',
                'threshold' => 200.00,
                'unit' => 'mg/Nm³',
                'formula' => null,
                'status' => 'active',
            ],
            [
                'code' => 'CO',
                'name' => 'Carbon Monoxide',
                'threshold' => 100.00,
                'unit' => 'mg/Nm³',
                'formula' => null,
                'status' => 'active',
            ],
            [
                'code' => 'Flow',
                'name' => 'Flow Velocity',
                'threshold' => 50.00,
                'unit' => 'm/s',
                'formula' => null,
                'status' => 'active',
            ],
            [
                'code' => 'Temp',
                'name' => 'Temperature',
                'threshold' => 150.00,
                'unit' => '°C',
                'formula' => null,
                'status' => 'active',
            ],
            [
                'code' => 'Humidity',
                'name' => 'Humidity',
                'threshold' => 80.00,
                'unit' => '%',
                'formula' => null,
                'status' => 'active',
            ],
            [
                'code' => 'Pressure',
                'name' => 'Pressure',
                'threshold' => 105.00,
                'unit' => 'kPa',
                'formula' => null,
                'status' => 'active',
            ],
        ];

        // Insert parameters untuk Cerobong 1
        foreach ($parameters as $param) {
            Parameter::firstOrCreate(
                [
                    'code' => $param['code'],
                    'cerobong_id' => $cerobong1->id,
                ],
                [
                    'name' => $param['name'],
                    'threshold' => $param['threshold'],
                    'unit' => $param['unit'],
                    'formula' => $param['formula'],
                    'status' => $param['status'],
                ]
            );
        }

        // Insert parameters untuk Cerobong 2 (hanya yang aktif)
        $activeParams = array_filter($parameters, fn($p) => $p['status'] === 'active');
        foreach ($activeParams as $param) {
            Parameter::firstOrCreate(
                [
                    'code' => $param['code'],
                    'cerobong_id' => $cerobong2->id,
                ],
                [
                    'name' => $param['name'],
                    'threshold' => $param['threshold'],
                    'unit' => $param['unit'],
                    'formula' => $param['formula'],
                    'status' => $param['status'],
                ]
            );
        }

        $this->command->info('✅ ParameterSeeder: Created ' . (count($parameters) + count($activeParams)) . ' parameters');
    }
}
