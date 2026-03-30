<?php

namespace Database\Seeders;

use App\Models\Cerobong;
use Illuminate\Database\Seeder;

class CerobongSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $cerobong = [
            'code' => 'CB001',
            'name' => 'Cerobong Unit 1 - PLTU Suralaya',
            'stack_id' => '1',
            'status' => 'active',
            'send_to_klhk' => true,
            'description' => 'Cerobong untuk Unit 1 Pembangkit Listrik Tenaga Uap',
        ];

        Cerobong::updateOrCreate(
            ['code' => $cerobong['code']],
            $cerobong
        );

        Cerobong::query()
            ->where('code', 'CB002')
            ->delete();

        $this->command->info('✅ CerobongSeeder: Ensured 1 cerobong (CB001) only');
    }
}
