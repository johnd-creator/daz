<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Cerobong;
use Carbon\Carbon;

class SensorDataSeeder extends Seeder
{
    public function run(): void
    {
        $cerobongs = Cerobong::all();

        $parameters = [
            'SO2', 'NOx', 'O2', 'PM', 'Hg', 'CO2', 'Laju_alir',
            'NO', 'NO2', 'CO', 'Flow', 'Temp', 'Humidity', 'Pressure'
        ];

        $baseValues = [
            'SO2' => 450.00,
            'NOx' => 320.00,
            'O2' => 7.50,
            'PM' => 85.00,
            'Hg' => 0.025,
            'CO2' => 12.00,
            'Laju_alir' => 150.00,
            'NO' => 250.00,
            'NO2' => 150.00,
            'CO' => 75.00,
            'Flow' => 25.00,
            'Temp' => 120.00,
            'Humidity' => 65.00,
            'Pressure' => 101.00,
        ];

        $startTime = now()->subHours(24);

        $totalRecords = 0;
        $chunkSize = 1000;

        foreach ($cerobongs as $cerobong) {
            $this->command->info("Generating data for {$cerobong->code} (stack_id: {$cerobong->stack_id})...");

            $batch = [];

            for ($i = 0; $i < 10000; $i++) {
                $waktu = $startTime->copy()->addSeconds(
                    rand(0, 86400)
                );

                foreach ($parameters as $parameter) {
                    $base = $baseValues[$parameter] ?? 100;
                    $variation = $base * 0.3;
                    $random = (rand(-30, 30) / 100);
                    $value = round($base + ($variation * $random), 2);

                    $valueNormalisasi = round($value * 1.05, 2);
                    $valueCorrection = round($value * 0.02, 2);
                    $valueFinal = round($value, 2);

                    $batch[] = [
                        'parameter_code' => $parameter,
                        'stack_id' => $cerobong->stack_id,
                        'value' => $value,
                        'value_normalisasi' => $valueNormalisasi,
                        'value_correction' => $valueCorrection,
                        'value_final' => $valueFinal,
                        'waktu' => $waktu,
                        'created_at' => now(),
                    ];

                    $totalRecords++;

                    if (count($batch) >= $chunkSize) {
                        DB::connection('pgsql_qdb')
                            ->table('data_realtime')
                            ->insert($batch);
                        $batch = [];
                    }
                }

                if (($i * count($parameters)) % 14000 === 0) {
                    $generated = $i * count($parameters);
                    $this->command->info("  Generated {$generated} records for {$cerobong->code}...");
                }
            }

            if (!empty($batch)) {
                DB::connection('pgsql_qdb')
                    ->table('data_realtime')
                    ->insert($batch);
            }

            $this->command->info("✅ Generated 140,000 records for {$cerobong->code}");
        }

        $this->command->info("✅ SensorDataSeeder: Generated {$totalRecords} total records");
    }
}