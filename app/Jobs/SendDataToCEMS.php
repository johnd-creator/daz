<?php

namespace App\Jobs;

use App\Models\Cerobong;
use App\Models\Config;
use App\Models\SensorData;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendDataToCEMS implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 180;

    private string $cemsUrl;

    private string $clientId;

    private string $secretId;

    public function __construct()
    {
        // Config will be loaded in handle() method to avoid database access during instantiation
    }

    public function handle(): void
    {
        // Lazy load config to avoid database access during job instantiation
        $this->cemsUrl = Config::getValueByKey('cems_url', 'http://192.168.198.22/cems/sandbox/index.php');
        $this->clientId = Config::getValueByKey('client_id', '');
        $this->secretId = Config::getValueByKey('secret_id', '');

        $startTime = microtime(true);

        Log::info('SendDataToCEMS: Starting job');

        try {
            $unsentData = SensorData::notSentToCEMS()
                ->where('waktu', '>=', now()->subHours(24))
                ->orderBy('waktu')
                ->limit(100)
                ->get();

            if ($unsentData->isEmpty()) {
                Log::info('SendDataToCEMS: No new data to send');

                return;
            }

            $groupedData = $unsentData->groupBy('stack_id');

            foreach ($groupedData as $stackId => $dataGroup) {
                $this->sendDataForCerobong($stackId, $dataGroup);
            }

            $duration = (microtime(true) - $startTime) * 1000;

            Log::info("SendDataToCEMS: Completed in {$duration}ms, sent {$unsentData->count()} records");

        } catch (\Exception $e) {
            Log::error('SendDataToCEMS: Failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $this->release(120);
        }
    }

    private function sendDataForCerobong(string $stackId, \Illuminate\Database\Eloquent\Collection $dataGroup): void
    {
        $cerobong = Cerobong::where('stack_id', $stackId)->first();

        if (! $cerobong || ! $cerobong->send_to_klhk) {
            Log::info("Cerobong {$stackId} not found or not sending to KLHK");

            return;
        }

        $aggregatedData = $this->aggregateDataByWaktu($dataGroup);

        foreach ($aggregatedData as $waktu => $parameters) {
            $this->sendSingleDataPoint($cerobong, $waktu, $parameters);
        }
    }

    private function aggregateDataByWaktu(\Illuminate\Database\Eloquent\Collection $dataGroup): array
    {
        $aggregated = [];

        foreach ($dataGroup as $data) {
            $waktu = $data->waktu->format('Y-m-d H:i:00');

            if (! isset($aggregated[$waktu])) {
                $aggregated[$waktu] = [];
            }

            $aggregated[$waktu][$data->parameter_code] = round($data->avg_value, 2);
        }

        return $aggregated;
    }

    private function sendSingleDataPoint(Cerobong $cerobong, string $waktu, array $parameters): void
    {
        try {
            $payload = [
                'SO2' => $parameters['SO2'] ?? 0,
                'NOx' => $parameters['NOx'] ?? 0,
                'O2' => $parameters['O2'] ?? 0,
                'PM' => $parameters['PM'] ?? 0,
                'Hg' => $parameters['Hg'] ?? 0,
                'CO2' => $parameters['CO2'] ?? 0,
                'laju_alir' => $parameters['Laju_alir'] ?? 0,
                'waktu' => $waktu,
                'status' => 'valid',
                'status_partikulat' => 'valid',
                'status_gas' => 'valid',
                'fuel' => 'coal',
                'load' => '0',
                'cerobong_id' => $cerobong->id,
            ];

            $response = Http::timeout(30)->post($this->cemsUrl, $payload);

            if ($response->successful()) {
                $this->markAsSent($cerobong->stack_id, $parameters, $waktu);

                Log::info("CEMS: Data sent successfully for cerobong {$cerobong->code} at {$waktu}");
            } else {
                Log::warning("CEMS: Failed to send data for cerobong {$cerobong->code}", [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            }

        } catch (\Exception $e) {
            Log::error("CEMS: Exception sending data for cerobong {$cerobong->code}", [
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function markAsSent(string $stackId, array $parameters, string $waktu): void
    {
        foreach (array_keys($parameters) as $paramCode) {
            SensorData::where('stack_id', $stackId)
                ->where('parameter_code', $paramCode)
                ->where('waktu', $waktu)
                ->update([
                    'sent_to_cems' => true,
                    'sent_to_klhk' => 'pending',
                ]);
        }
    }

    public function failed(\Exception $exception): void
    {
        Log::error('SendDataToCEMS: Job failed permanently', [
            'error' => $exception->getMessage(),
        ]);
    }
}
