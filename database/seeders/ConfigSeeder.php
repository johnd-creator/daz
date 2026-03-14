<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ConfigSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // ==================================================
        // SEEDER: Configs (System Configuration)
        // ==================================================
        // KONSEP: Setup konfigurasi dasar untuk sistem
        // Konfigurasi ini akan digunakan di seluruh aplikasi
        // ==================================================

        $configs = [
            // KLHK Configuration
            [
                'key' => 'klhk_url',
                'value' => 'https://ditppu.menlhk.go.id/sispekv2/api/v2/',
                'description' => 'URL KLHK SISPEK V2 API',
                'type' => 'string',
                'group' => 'klhk',
                'is_encrypted' => false,
            ],
            [
                'key' => 'klhk_token_endpoint',
                'value' => '/api/v2/token',
                'description' => 'KLHK Token Endpoint',
                'type' => 'string',
                'group' => 'klhk',
                'is_encrypted' => false,
            ],
            [
                'key' => 'klhk_submit_endpoint',
                'value' => '/api/v2/submit',
                'description' => 'KLHK Submit Endpoint',
                'type' => 'string',
                'group' => 'klhk',
                'is_encrypted' => false,
            ],
            [
                'key' => 'klhk_client_id',
                'value' => '36a3f70e918248671c438a81d478bf6c',
                'description' => 'KLHK Client ID',
                'type' => 'string',
                'group' => 'klhk',
                'is_encrypted' => true,  // Sensitive data
            ],
            [
                'key' => 'klhk_secret_id',
                'value' => 'ed472d1bce3ed19f131f9feb8b9f4a77a3f29923f85648a27e3484c4e103bbc0',
                'description' => 'KLHK Secret ID',
                'type' => 'string',
                'group' => 'klhk',
                'is_encrypted' => true,  // Sensitive data
            ],

            // CEMS Configuration
            [
                'key' => 'cems_url',
                'value' => 'http://192.168.198.22/cems/sandbox/index.php',
                'description' => 'CEMS Server URL',
                'type' => 'string',
                'group' => 'cems',
                'is_encrypted' => false,
            ],

            // Sensor Configuration
            [
                'key' => 'sensor_read_interval',
                'value' => '1',
                'description' => 'Sensor read interval (seconds)',
                'type' => 'integer',
                'group' => 'sensor',
                'is_encrypted' => false,
            ],
            [
                'key' => 'sensor_aggregation_interval',
                'value' => '5',
                'description' => 'Data aggregation interval (minutes)',
                'type' => 'integer',
                'group' => 'sensor',
                'is_encrypted' => false,
            ],
            [
                'key' => 'interval_minutes',
                'value' => '5',
                'description' => 'Aggregation interval in minutes for background jobs',
                'type' => 'integer',
                'group' => 'sensor',
                'is_encrypted' => false,
            ],
            [
                'key' => 'client_id',
                'value' => '36a3f70e918248671c438a81d478bf6c',
                'description' => 'CEMS Client ID',
                'type' => 'string',
                'group' => 'cems',
                'is_encrypted' => false,
            ],
            [
                'key' => 'secret_id',
                'value' => 'ed472d1bce3ed19f131f9feb8b9f4a77a3f29923f85648a27e3484c4e103bbc0',
                'description' => 'CEMS Secret ID',
                'type' => 'string',
                'group' => 'cems',
                'is_encrypted' => false,
            ],

            // Data Retention Configuration
            [
                'key' => 'data_retention_days',
                'value' => '90',
                'description' => 'Data retention period (days)',
                'type' => 'integer',
                'group' => 'data',
                'is_encrypted' => false,
            ],

            // Notification Configuration
            [
                'key' => 'telegram_enabled',
                'value' => 'false',
                'description' => 'Enable Telegram notifications',
                'type' => 'boolean',
                'group' => 'notification',
                'is_encrypted' => false,
            ],
            [
                'key' => 'telegram_bot_token',
                'value' => '',
                'description' => 'Telegram Bot Token',
                'type' => 'string',
                'group' => 'notification',
                'is_encrypted' => true,  // Sensitive data
            ],
            [
                'key' => 'telegram_chat_id',
                'value' => '',
                'description' => 'Telegram Chat ID',
                'type' => 'string',
                'group' => 'notification',
                'is_encrypted' => false,
            ],
        ];

        foreach ($configs as $config) {
            DB::table('configs')->insert($config);
        }

        $this->command->info('✅ ConfigSeeder: Created ' . count($configs) . ' configurations');
    }
}
