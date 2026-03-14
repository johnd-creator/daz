<?php

namespace App\Jobs;

use App\Models\Cerobong;
use App\Models\Config;
use App\Models\Parameter;
use App\Models\SensorData;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AggregateSensorData implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    private array $parameters = ['SO2', 'NOx', 'O2', 'PM', 'Hg', 'CO2', 'Laju_alir'];

    public function __construct() {}

    public function handle(): void
    {
        $startTime = microtime(true);

        Log::info('AggregateSensorData: Starting aggregation job');

        try {
            $intervalMinutes = (int) Config::getValueByKey('interval_minutes', 5);
            $now = now();
            $from = $now->copy()->subMinutes($intervalMinutes);
            $to = $now->copy();

            $cerobongs = Cerobong::active()->get();

            foreach ($cerobongs as $cerobong) {
                $this->aggregateForCerobong($cerobong, $from, $to);
            }

            $duration = (microtime(true) - $startTime) * 1000;

            Log::info("AggregateSensorData: Completed in {$duration}ms");

            dispatch(new SendDataToCEMS);

        } catch (\Exception $e) {
            Log::error('AggregateSensorData: Failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $this->release(60);
        }
    }

    private function aggregateForCerobong(Cerobong $cerobong, CarbonInterface $from, CarbonInterface $to): void
    {
        foreach ($this->parameters as $parameterCode) {
            $parameter = Parameter::byCode($parameterCode)
                ->byCerobong($cerobong->id)
                ->active()
                ->first();

            if (! $parameter) {
                continue;
            }

            $this->aggregateParameter($cerobong, $parameter, $from, $to);
        }
    }

    private function aggregateParameter(
        Cerobong $cerobong,
        Parameter $parameter,
        CarbonInterface $from,
        CarbonInterface $to
    ): void {
        $startTime = microtime(true);

        $data = DB::connection('pgsql_qdb')
            ->table('data_realtime')
            ->where('stack_id', $cerobong->stack_id)
            ->where('parameter_code', $parameter->code)
            ->whereBetween('waktu', [$from, $to])
            ->get();

        if ($data->isEmpty()) {
            Log::warning("No data found for {$parameter->code} in cerobong {$cerobong->code}");

            return;
        }

        $processedValues = $data
            ->pluck('value_final')
            ->filter(fn ($value): bool => $value !== null)
            ->map(fn ($value): float => (float) $value)
            ->values();

        $avgValue = $processedValues->isNotEmpty() ? (float) $processedValues->avg() : 0.0;
        $minValue = $processedValues->isNotEmpty() ? (float) $processedValues->min() : 0.0;
        $maxValue = $processedValues->isNotEmpty() ? (float) $processedValues->max() : 0.0;
        $count = $processedValues->count();

        $waktu = $from->format('Y-m-d H:i:00');

        $existingData = SensorData::where('parameter_code', $parameter->code)
            ->where('stack_id', $cerobong->stack_id)
            ->where('waktu', $waktu)
            ->first();

        if ($existingData) {
            $existingData->update([
                'avg_value' => $avgValue,
                'min_value' => $minValue,
                'max_value' => $maxValue,
                'count' => $count,
            ]);

            $duration = (microtime(true) - $startTime) * 1000;

            Log::info("Updated aggregation for {$parameter->code} in cerobong {$cerobong->code}", [
                'avg_value' => $avgValue,
                'count' => $count,
                'duration_ms' => round($duration, 2),
            ]);
        } else {
            SensorData::create([
                'parameter_code' => $parameter->code,
                'stack_id' => $cerobong->stack_id,
                'avg_value' => $avgValue,
                'min_value' => $minValue,
                'max_value' => $maxValue,
                'count' => $count,
                'waktu' => $waktu,
                'sent_to_cems' => false,
            ]);

            $duration = (microtime(true) - $startTime) * 1000;

            Log::info("Created aggregation for {$parameter->code} in cerobong {$cerobong->code}", [
                'avg_value' => $avgValue,
                'count' => $count,
                'duration_ms' => round($duration, 2),
            ]);
        }
    }

    public function failed(\Exception $exception): void
    {
        Log::error('AggregateSensorData: Job failed permanently', [
            'error' => $exception->getMessage(),
        ]);
    }
}
