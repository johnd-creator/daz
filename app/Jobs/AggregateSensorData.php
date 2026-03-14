<?php

namespace App\Jobs;

use App\Models\Cerobong;
use App\Models\Config;
use App\Models\Parameter;
use App\Models\SensorData;
use App\Services\FormulaEvaluationService;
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

        // Apply FormulaEvaluationService to raw data
        // ====================================================================
        // KONSEP: Apply formula pipeline (normalize → adjust → constant → correction)
        // ke setiap raw data point sebelum calculate statistics
        $formulaService = new FormulaEvaluationService();
        $processedValues = [];
        $totalFormulaTime = 0;

        foreach ($data as $item) {
            $formulaStartTime = microtime(true);

            // Get raw value (prioritize value_raw over value_final)
            $rawValue = $item->value_raw ?? $item->value_final;

            // Prepare context variables untuk correction
            $context = [
                'O2' => $item->O2 ?? 7, // Default O2 value jika tidak available
                'threshold' => $parameter->threshold,
                'constant' => $parameter->constant ?? 0,
            ];

            try {
                // Apply full formula pipeline
                $processedValue = $formulaService->applyFormulas(
                    $rawValue,
                    $parameter,
                    $context
                );

                $processedValues[] = $processedValue;

                $formulaTime = (microtime(true) - $formulaStartTime) * 1000;
                $totalFormulaTime += $formulaTime;
            } catch (\Exception $e) {
                // Jika formula evaluation fails, gunakan raw value
                Log::warning("Formula evaluation failed for {$parameter->code}", [
                    'raw_value' => $rawValue,
                    'error' => $e->getMessage(),
                ]);

                $processedValues[] = $rawValue;
            }
        }

        // Calculate statistics dari processed values
        $avgValue = count($processedValues) > 0 ? array_sum($processedValues) / count($processedValues) : 0;
        $minValue = count($processedValues) > 0 ? min($processedValues) : 0;
        $maxValue = count($processedValues) > 0 ? max($processedValues) : 0;
        $count = count($processedValues);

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
                'formula_time_ms' => round($totalFormulaTime, 2),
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
                'formula_time_ms' => round($totalFormulaTime, 2),
            ]);
        }

        // Performance monitoring
        $avgFormulaTime = $count > 0 ? $totalFormulaTime / $count : 0;

        if ($avgFormulaTime > 10) {
            Log::alert("Slow formula evaluation detected", [
                'parameter' => $parameter->code,
                'avg_time_ms' => round($avgFormulaTime, 2),
                'total_time_ms' => round($totalFormulaTime, 2),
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
