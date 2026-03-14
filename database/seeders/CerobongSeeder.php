<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Cerobong;

class CerobongSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // ==================================================
        // SEEDER: Cerobong (Chimney/Stack)
        // ==================================================
        // KONSEP: Buat sample data cerobong untuk testing
        // Dalam produksi, akan ada lebih banyak cerobong
        // ==================================================

        $cerobongs = [
            [
                'code' => 'CB001',
                'name' => 'Cerobong Unit 1 - PLTU Suralaya',
                'stack_id' => '1',
                'status' => 'active',
                'send_to_klhk' => true,
                'description' => 'Cerobong untuk Unit 1 Pembangkit Listrik Tenaga Uap',
            ],
            [
                'code' => 'CB002',
                'name' => 'Cerobong Unit 2 - PLTU Suralaya',
                'stack_id' => '2',
                'status' => 'maintenance',
                'send_to_klhk' => true,
                'maintenance_from' => now()->subDays(7),
                'maintenance_to' => now()->addDays(7),
                'description' => 'Cerobong untuk Unit 2 (sedang maintenance)',
            ],
        ];

        foreach ($cerobongs as $cerobong) {
            Cerobong::firstOrCreate(
                ['code' => $cerobong['code']],
                $cerobong
            );
        }

        $this->command->info('✅ CerobongSeeder: Created ' . count($cerobongs) . ' cerobongs');
    }
}
