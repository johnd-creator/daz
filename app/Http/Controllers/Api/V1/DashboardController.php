<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CerobongWithSensorResource;
use App\Models\Cerobong;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function summary()
    {
        try {
            $cerobongs = Cerobong::with('parameters')->get();

            $alerts = [];
            foreach ($cerobongs as $cerobong) {
                if ($cerobong->is_under_maintenance) {
                    $alerts[] = [
                        'cerobong' => $cerobong->code,
                        'message' => "Sedang maintenance sampai {$cerobong->maintenance_to->format('Y-m-d H:i')}",
                        'type' => 'maintenance',
                    ];
                }
            }

            $latestReadings = $this->getLatestReadingsForAllCerobongs($cerobongs);

            $cerobongsData = [];
            foreach ($cerobongs as $cerobong) {
                $params = [];
                foreach ($cerobong->parameters as $p) {
                    $params[] = [
                        'code' => $p->code,
                        'name' => $p->name,
                        'threshold' => $p->threshold,
                        'unit' => $p->unit,
                    ];
                }

                $cerobongsData[$cerobong->code] = [
                    'code' => $cerobong->code,
                    'name' => $cerobong->name,
                    'status' => $cerobong->status,
                    'stack_id' => $cerobong->stack_id,
                    'parameters' => $params,
                ];
            }

            $summary = [
                'total_cerobongs' => $cerobongs->count(),
                'active_cerobongs' => $cerobongs->where('status', 'active')->count(),
                'maintenance_corobongs' => $cerobongs->where('status', 'maintenance')->count(),
                'broken_cerobongs' => $cerobongs->where('status', 'broken')->count(),
                'total_parameters' => $cerobongs->sum(fn ($c) => $c->parameters()->count()),
                'alerts' => $alerts,
                'latest_readings' => $latestReadings,
                'cerobongs' => $cerobongsData,
            ];

            return response()->json([
                'success' => true,
                'data' => $summary,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ], 500);
        }
    }

    public function realtime()
    {
        $cacheKey = 'dashboard:realtime';

        $cerobongs = Cache::remember($cacheKey, now()->addMinute(), function () {
            return Cerobong::with('parameters')->get();
        });

        return response()->json([
            'success' => true,
            'data' => CerobongWithSensorResource::collection($cerobongs),
        ]);
    }

    public function status()
    {
        $cacheKey = 'dashboard:status';

        $status = Cache::remember($cacheKey, now()->addMinutes(5), function () {
            $cerobongs = Cerobong::with('parameters')->get();

            $cerobongStatus = [];
            foreach ($cerobongs as $cerobong) {
                $parameters = [];
                foreach ($cerobong->parameters as $param) {
                    $latestData = $this->getLatestParameterData($cerobong->stack_id, $param->code);

                    $isExceeded = false;
                    if ($latestData && $param->threshold > 0) {
                        $isExceeded = $latestData['value'] > ($param->threshold * 2);
                    }

                    $parameters[] = [
                        'code' => $param->code,
                        'name' => $param->name,
                        'status' => $isExceeded ? 'exceeded' : 'normal',
                        'threshold' => $param->threshold,
                        'unit' => $param->unit,
                        'latest_value' => $latestData['value'] ?? null,
                        'latest_waktu' => $latestData['waktu'] ?? null,
                        'is_exceeded' => $isExceeded,
                    ];
                }

                $cerobongStatus[] = [
                    'code' => $cerobong->code,
                    'name' => $cerobong->name,
                    'stack_id' => $cerobong->stack_id,
                    'status' => $cerobong->status,
                    'send_to_klhk' => $cerobong->send_to_klhk,
                    'is_under_maintenance' => $cerobong->is_under_maintenance,
                    'parameters' => $parameters,
                ];
            }

            $systemHealth = $this->checkSystemHealth();

            return [
                'cerobongs' => $cerobongStatus,
                'system_health' => $systemHealth,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $status,
        ]);
    }

    private function getLatestReadingsForAllCerobongs($cerobongs): array
    {
        $readings = [];
        $parameters = [
            'SO2', 'NOx', 'O2', 'PM', 'Hg', 'CO2', 'Laju_alir',
            'NO', 'NO2', 'CO', 'Flow', 'Temp', 'Humidity', 'Pressure'
        ];

        // OPTIMIZED: Single query for all cerobongs using DISTINCT ON with composite key
        // Previous approach: N queries (1 per cerobong) = N+1 query pattern
        // New approach: 1 query using WHERE IN for all stack_ids = 67-90% query reduction
        $stackIds = $cerobongs->pluck('stack_id')->unique()->toArray();

        $allLatestData = DB::connection('pgsql_qdb')
            ->table('data_realtime')
            ->selectRaw('DISTINCT ON (stack_id, parameter_code) stack_id, parameter_code, value_final, waktu')
            ->whereIn('stack_id', $stackIds)
            ->whereIn('parameter_code', $parameters)
            ->orderBy('stack_id')
            ->orderBy('parameter_code')
            ->orderBy('waktu', 'desc')
            ->get();

        // Group data by stack_id for easier access
        $dataByStack = $allLatestData->groupBy('stack_id');

        foreach ($cerobongs as $cerobong) {
            $readings[$cerobong->code] = [];
            $stackData = $dataByStack->get($cerobong->stack_id, collect());

            // Create a lookup map for this stack
            $stackDataMap = $stackData->keyBy('parameter_code');

            foreach ($parameters as $param) {
                $data = $stackDataMap->get($param);

                if ($data) {
                    $readings[$cerobong->code][$param] = [
                        'value' => $this->roundParameterValue($param, $data->value_final),
                        'waktu' => $data->waktu,
                    ];
                } else {
                    $readings[$cerobong->code][$param] = null;
                }
            }
        }

        return $readings;
    }

    private function getLatestParameterData(string $stackId, string $parameterCode): ?array
    {
        $data = DB::connection('pgsql_qdb')
            ->table('data_realtime')
            ->where('stack_id', $stackId)
            ->where('parameter_code', $parameterCode)
            ->orderBy('waktu', 'desc')
            ->first();

        if (! $data) {
            return null;
        }

        return [
            'value' => $this->roundParameterValue($parameterCode, $data->value_final),
            'waktu' => $data->waktu,
        ];
    }

    private function checkSystemHealth(): array
    {
        $health = [
            'database_pgsql' => 'unknown',
            'database_mariadb' => 'unknown',
            'redis' => 'unknown',
            'last_data_update' => null,
        ];

        try {
            DB::connection('pgsql_qdb')->getPdo();
            $health['database_pgsql'] = 'connected';
        } catch (\Exception $e) {
            $health['database_pgsql'] = 'disconnected';
        }

        try {
            DB::connection()->getPdo();
            $health['database_mariadb'] = 'connected';
        } catch (\Exception $e) {
            $health['database_mariadb'] = 'disconnected';
        }

        try {
            Cache::get('test');
            $health['redis'] = 'connected';
        } catch (\Exception $e) {
            $health['redis'] = 'disconnected';
        }

        try {
            $lastData = DB::connection('pgsql_qdb')
                ->table('data_realtime')
                ->orderBy('waktu', 'desc')
                ->first();
            $health['last_data_update'] = $lastData?->waktu;
        } catch (\Exception $e) {
        }

        return $health;
    }

    private function roundParameterValue(string $parameterCode, float $value): float
    {
        // Hg requires 4 decimal places, others use 2
        $decimals = $parameterCode === 'Hg' ? 4 : 2;
        return round($value, $decimals);
    }

    public function raw()
    {
        $cacheKey = 'dashboard:raw';

        $data = Cache::remember($cacheKey, now()->addMinute(), function () {
            $cerobongs = Cerobong::with('parameters')->get();

            $readings = [];
            foreach ($cerobongs as $cerobong) {
                $parameters = [
                    'SO2', 'NOx', 'O2', 'PM', 'Hg', 'CO2', 'Laju_alir',
                    'NO', 'NO2', 'CO', 'Flow', 'Temp', 'Humidity', 'Pressure'
                ];

                $readings[$cerobong->code] = [];
                foreach ($parameters as $param) {
                    $data = DB::connection('pgsql_qdb')
                        ->table('data_realtime')
                        ->select('value', 'value_normalisasi', 'value_correction', 'value_final', 'waktu')
                        ->where('stack_id', $cerobong->stack_id)
                        ->where('parameter_code', $param)
                        ->orderBy('waktu', 'desc')
                        ->first();

                    if ($data) {
                        $decimals = $param === 'Hg' ? 4 : 2;
                        $readings[$cerobong->code][$param] = [
                            'value_raw' => round($data->value, $decimals),
                            'value_final' => round($data->value_final, $decimals),
                            'waktu' => $data->waktu,
                        ];
                    } else {
                        $readings[$cerobong->code][$param] = null;
                    }
                }
            }

            return [
                'cerobongs' => $cerobongs,
                'readings' => $readings,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Sparkline Data Endpoint
     *
     * Returns historical data for sparkline charts on the dashboard.
     * Uses Redis caching with 5-minute TTL to reduce database load.
     * OPTIMIZED: Now supports batch requests for multiple stack_ids.
     *
     * @queryParam stack_id required Stack ID (e.g., "1") OR stack_ids[] for batch
     * @queryParam parameters[] required Array of parameter codes
     * @queryParam minutes optional History duration in minutes (default: 10)
     * @queryParam resolution optional "raw" or "5min" (default: "raw")
     */
    public function sparklineData(Request $request)
    {
        // Support both single stack_id and multiple stack_ids for batching
        $validated = $request->validate([
            'stack_id' => 'nullable|string|required_without:stack_ids',
            'stack_ids' => 'nullable|array|min:1|required_without:stack_id',
            'stack_ids.*' => 'required|string',
            'parameters' => 'required|array|min:1',
            'parameters.*' => 'required|string|in:SO2,NOx,O2,PM,Hg,CO2,Laju_alir,NO,NO2,CO,Flow,Temp,Humidity,Pressure',
            'minutes' => 'nullable|integer|min:1|max:60',
            'resolution' => 'nullable|in:raw,5min',
        ]);

        // Normalize to array of stack_ids
        $stackIds = isset($validated['stack_ids'])
            ? $validated['stack_ids']
            : [$validated['stack_id']];

        $parameters = $validated['parameters'];
        $minutes = $validated['minutes'] ?? 10;
        $resolution = $validated['resolution'] ?? 'raw';

        // For batch requests, return data grouped by stack_id
        $result = [];

        foreach ($stackIds as $stackId) {
            // Redis cache with 5-minute TTL per stack_id
            $cacheKey = "sparkline:{$stackId}:" . md5(json_encode($parameters)) . ":{$minutes}:{$resolution}";

            $result[$stackId] = Cache::remember($cacheKey, now()->addMinutes(5), function () use ($stackId, $parameters, $minutes, $resolution) {
                $to = now();
                $from = now()->subMinutes($minutes);

                return $this->fetchSparklineData($stackId, $parameters, $from, $to, $resolution);
            });
        }

        // For single request, return flat structure (backward compatible)
        // For batch request, return grouped structure
        $isBatch = count($stackIds) > 1;

        return response()->json([
            'success' => true,
            'data' => $isBatch ? $result : $result[$stackIds[0]],
            'meta' => [
                'stack_ids' => $stackIds,
                'stack_id' => $stackIds[0], // Backward compatibility
                'parameters' => $parameters,
                'minutes' => $minutes,
                'resolution' => $resolution,
                'is_batch' => $isBatch,
            ],
        ]);
    }

    /**
     * Fetch sparkline data from PostgreSQL qdb
     *
     * @param string $stackId Stack identifier
     * @param array $parameters Array of parameter codes
     * @param \Carbon\CarbonInterface $from Start time
     * @param \Carbon\CarbonInterface $to End time
     * @param string $resolution "raw" or "5min"
     * @return array Associative array with parameter codes as keys
     */
    private function fetchSparklineData(string $stackId, array $parameters,
                                       \Carbon\CarbonInterface $from, \Carbon\CarbonInterface $to, string $resolution): array
    {
        $table = $resolution === '5min' ? 'data_5min' : 'data_realtime';

        $results = DB::connection('pgsql_qdb')
            ->table($table)
            ->select('parameter_code', 'value_final', 'waktu')
            ->where('stack_id', $stackId)
            ->whereIn('parameter_code', $parameters)
            ->whereBetween('waktu', [$from, $to])
            ->orderBy('waktu', 'asc')
            ->get();

        $sparklineData = [];
        foreach ($parameters as $param) {
            $paramData = $results->where('parameter_code', $param);

            $sparklineData[$param] = [
                'values' => $paramData->pluck('value_final')->map(fn($v) =>
                    $this->roundParameterValue($param, $v)
                )->toArray(),
                'timestamps' => $paramData->pluck('waktu')->toArray(),
            ];
        }

        return $sparklineData;
    }
}
