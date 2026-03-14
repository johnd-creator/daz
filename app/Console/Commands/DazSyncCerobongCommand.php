<?php

namespace App\Console\Commands;

use App\Models\Cerobong;
use App\Models\Config;
use App\Models\Parameter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class DazSyncCerobongCommand extends Command
{
    protected $signature = 'daz:sync-cerobong {--url= : CEMS server URL}';

    protected $description = 'Sync cerobong and parameter config from CEMS server';

    public function handle(): int
    {
        $this->info('Syncing cerobong and parameter config from CEMS...');

        $url = $this->option('url') ?? Config::getValueByKey('cems_url', 'http://192.168.198.22/cems/');

        try {
            $this->syncCerobongs($url);
            $this->syncParameters($url);

            $this->info('✅ Sync completed successfully!');

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $this->error("❌ Sync failed: {$e->getMessage()}");

            return Command::FAILURE;
        }
    }

    private function syncCerobongs(string $baseUrl): void
    {
        $this->info('Syncing cerobongs...');

        $response = Http::timeout(30)->get($baseUrl.'api/cerobongs');

        if (! $response->successful()) {
            throw new \Exception("Failed to fetch cerobongs: {$response->status()}");
        }

        $cerobongs = $response->json();

        foreach ($cerobongs as $cerobongData) {
            Cerobong::updateOrCreate(
                ['stack_id' => $cerobongData['stack_id']],
                [
                    'code' => $cerobongData['code'],
                    'name' => $cerobongData['name'],
                    'status' => $cerobongData['status'] ?? 'active',
                    'send_to_klhk' => $cerobongData['send_to_klhk'] ?? true,
                ]
            );

            $this->line("  ✓ Synced cerobong: {$cerobongData['code']}");
        }
    }

    private function syncParameters(string $baseUrl): void
    {
        $this->info('Syncing parameters...');

        $response = Http::timeout(30)->get($baseUrl.'api/parameters');

        if (! $response->successful()) {
            throw new \Exception("Failed to fetch parameters: {$response->status()}");
        }

        $parameters = $response->json();

        foreach ($parameters as $paramData) {
            $cerobong = Cerobong::where('stack_id', $paramData['stack_id'])->first();

            if (! $cerobong) {
                $this->warn("  ⚠ Cerobong {$paramData['stack_id']} not found, skipping parameter {$paramData['code']}");

                continue;
            }

            Parameter::updateOrCreate(
                [
                    'code' => $paramData['code'],
                    'cerobong_id' => $cerobong->id,
                ],
                [
                    'name' => $paramData['name'],
                    'threshold' => $paramData['threshold'],
                    'unit' => $paramData['unit'],
                    'formula' => $paramData['formula'] ?? null,
                    'status' => $paramData['status'] ?? 'active',
                ]
            );

            $this->line("  ✓ Synced parameter: {$paramData['code']}");
        }
    }
}
