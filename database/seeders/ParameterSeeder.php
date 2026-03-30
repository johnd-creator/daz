<?php

namespace Database\Seeders;

use App\Models\Cerobong;
use App\Models\Parameter;
use Illuminate\Database\Seeder;

class ParameterSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $cerobong1 = Cerobong::firstOrCreate(
            ['code' => 'CB001'],
            [
                'name' => 'Cerobong Unit 1 - PLTU Suralaya',
                'stack_id' => '1',
                'status' => 'active',
                'send_to_klhk' => true,
                'description' => 'Cerobong untuk Unit 1 Pembangkit Listrik Tenaga Uap',
            ]
        );

        $parameters = [
            [
                'code' => 'SO2',
                'parameter_code' => 'SO2',
                'name' => 'Sulfur Dioxide',
                'threshold' => 550.00,
                'unit' => 'mg/Nm³',
                'formula' => null,
                'modbus_address' => '3150',
                'modbus_datatype' => 'float32',
                'modbus_register_type' => 'holding',
                'modbus_address_base' => null,
                'modbus_zero_based' => null,
                'status' => 'active',
            ],
            [
                'code' => 'NOx',
                'parameter_code' => 'NOx',
                'name' => 'Nitrogen Oxides',
                'threshold' => 400.00,
                'unit' => 'mg/Nm³',
                'formula' => null,
                'modbus_address' => '3112',
                'modbus_datatype' => 'float32',
                'modbus_register_type' => 'holding',
                'status' => 'active',
            ],
            [
                'code' => 'O2',
                'parameter_code' => 'O2',
                'name' => 'Oxygen',
                'threshold' => 20.00,
                'unit' => '%',
                'formula' => null,
                'modbus_address' => '3114',
                'modbus_datatype' => 'float32',
                'modbus_register_type' => 'holding',
                'status' => 'active',
            ],
            [
                'code' => 'PM',
                'parameter_code' => 'PM',
                'name' => 'Particulate Matter',
                'threshold' => 150.00,
                'unit' => 'mg/Nm³',
                'formula' => null,
                'modbus_address' => '3100',
                'modbus_datatype' => 'float32',
                'modbus_register_type' => 'holding',
                'status' => 'active',
            ],
            [
                'code' => 'Hg',
                'parameter_code' => 'Hg',
                'name' => 'Mercury',
                'threshold' => 0.03,
                'unit' => 'mg/Nm³',
                'formula' => null,
                'modbus_address' => '3106',
                'modbus_datatype' => 'float32',
                'modbus_register_type' => 'holding',
                'status' => 'active',
            ],
            [
                'code' => 'CO2',
                'parameter_code' => 'CO2',
                'name' => 'Carbon Dioxide',
                'threshold' => 15.00,
                'unit' => '%',
                'formula' => null,
                'modbus_address' => '3124',
                'modbus_datatype' => 'float32',
                'modbus_register_type' => 'holding',
                'status' => 'active',
            ],
            [
                'code' => 'Laju_alir',
                'parameter_code' => 'Laju_alir',
                'name' => 'Flow Rate',
                'threshold' => 200.00,
                'unit' => 'm³/s',
                'formula' => null,
                'modbus_address' => '3102',
                'modbus_datatype' => 'float32',
                'modbus_register_type' => 'holding',
                'status' => 'active',
            ],
            [
                'code' => 'NO',
                'parameter_code' => 'NO',
                'name' => 'Nitric Oxide',
                'threshold' => 300.00,
                'unit' => 'mg/Nm³',
                'formula' => null,
                'modbus_address' => '3108',
                'modbus_datatype' => 'float32',
                'modbus_register_type' => 'holding',
                'status' => 'active',
            ],
            [
                'code' => 'NO2',
                'parameter_code' => 'NO2',
                'name' => 'Nitrogen Dioxide',
                'threshold' => 200.00,
                'unit' => 'mg/Nm³',
                'formula' => null,
                'modbus_address' => '3110',
                'modbus_datatype' => 'float32',
                'modbus_register_type' => 'holding',
                'status' => 'active',
            ],
            [
                'code' => 'CO',
                'parameter_code' => 'CO',
                'name' => 'Carbon Monoxide',
                'threshold' => 100.00,
                'unit' => 'mg/Nm³',
                'formula' => null,
                'modbus_address' => '3126',
                'modbus_datatype' => 'float32',
                'modbus_register_type' => 'holding',
                'modbus_address_base' => null,
                'modbus_zero_based' => null,
                'status' => 'active',
            ],
            [
                'code' => 'Flow',
                'parameter_code' => 'Flow',
                'name' => 'Flow Velocity',
                'threshold' => 50.00,
                'unit' => 'm/s',
                'formula' => null,
                'modbus_address' => '3102',
                'modbus_datatype' => 'float32',
                'modbus_register_type' => 'holding',
                'status' => 'active',
            ],
            [
                'code' => 'Temp',
                'parameter_code' => 'Temp',
                'name' => 'Temperature',
                'threshold' => 150.00,
                'unit' => '°C',
                'formula' => null,
                'modbus_address' => '3122',
                'modbus_datatype' => 'float32',
                'modbus_register_type' => 'holding',
                'status' => 'active',
            ],
            [
                'code' => 'Humidity',
                'parameter_code' => 'Humidity',
                'name' => 'Humidity',
                'threshold' => 80.00,
                'unit' => '%',
                'formula' => null,
                'modbus_address' => '3104',
                'modbus_datatype' => 'float32',
                'modbus_register_type' => 'holding',
                'status' => 'active',
            ],
            [
                'code' => 'Pressure',
                'parameter_code' => 'Pressure',
                'name' => 'Pressure',
                'threshold' => 105.00,
                'unit' => 'kPa',
                'formula' => null,
                'modbus_address' => '3118',
                'modbus_datatype' => 'float32',
                'modbus_register_type' => 'holding',
                'status' => 'active',
            ],
        ];

        // Insert parameters untuk Cerobong 1
        foreach ($parameters as $param) {
            Parameter::updateOrCreate(
                [
                    'code' => $param['code'],
                    'cerobong_id' => $cerobong1->id,
                ],
                [
                    'name' => $param['name'],
                    'threshold' => $param['threshold'],
                    'unit' => $param['unit'],
                    'parameter_code' => $param['parameter_code'],
                    'formula' => $param['formula'],
                    'modbus_address' => $param['modbus_address'],
                    'modbus_datatype' => $param['modbus_datatype'],
                    'modbus_register_type' => $param['modbus_register_type'],
                    'modbus_word_order' => $param['modbus_word_order'] ?? 'big',
                    'modbus_byte_order' => $param['modbus_byte_order'] ?? 'big',
                    'modbus_address_base' => $param['modbus_address_base'] ?? null,
                    'modbus_zero_based' => $param['modbus_zero_based'] ?? null,
                    'status' => $param['status'],
                ]
            );
        }

        $this->command->info('✅ ParameterSeeder: Ensured '.count($parameters).' parameters for CB001');
    }
}
