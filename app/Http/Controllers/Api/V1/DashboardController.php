<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CerobongWithSensorResource;
use App\Models\Cerobong;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    private const SENSOR_OFFLINE_THRESHOLD_SECONDS = 15;

    private const DASHBOARD_PARAMETERS = [
        'SO2', 'NOx', 'O2', 'PM', 'Hg', 'CO2', 'Laju_alir',
        'NO', 'NO2', 'CO', 'Flow', 'Temp', 'Humidity', 'Pressure',
    ];

    public function summary(): JsonResponse
    {
        try {
            $cerobongs = Cerobong::query()
                ->with(['parameters' => fn ($query) => $query->orderBy('code')])
                ->orderBy('code')
                ->get();

            $cerobongsData = $this->mapCerobongsForDashboard($cerobongs);

            $summary = [
                'total_cerobongs' => $cerobongs->count(),
                'active_cerobongs' => $cerobongs->where('status', 'active')->count(),
                'maintenance_cerobongs' => $cerobongs->where('status', 'maintenance')->count(),
                'broken_cerobongs' => $cerobongs->where('status', 'broken')->count(),
                'total_parameters' => $cerobongs->sum(fn ($cerobong) => $cerobong->parameters->count()),
                'alerts' => $this->buildMaintenanceAlerts($cerobongs),
                'latest_readings' => [],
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

    public function live(): JsonResponse
    {
        try {
            $cerobongs = Cerobong::query()
                ->select('id', 'code', 'stack_id', 'status', 'maintenance_from', 'maintenance_to')
                ->get();

            $lastUpdated = now()->toIso8601String();
            $lastSuccessfulAt = Cache::get('dashboard:live:last_successful_at');
            $liveData = [
                'active_cerobongs' => $cerobongs->where('status', 'active')->count(),
                'maintenance_cerobongs' => $cerobongs->where('status', 'maintenance')->count(),
                'broken_cerobongs' => $cerobongs->where('status', 'broken')->count(),
                'alerts' => $this->buildMaintenanceAlerts($cerobongs),
                'latest_readings' => [],
                'sensor_status_by_cerobong' => $this->buildUnknownSensorStatusMap($cerobongs),
                'collector_diagnostics_by_cerobong' => [],
                'last_updated' => $lastUpdated,
            ];
            $meta = [
                'data_status' => 'ok',
                'last_successful_at' => $lastSuccessfulAt,
            ];

            try {
                $liveData['latest_readings'] = $this->getLatestReadingsForAllCerobongs($cerobongs);
                $liveData['sensor_status_by_cerobong'] = $this->buildSensorStatusByCerobong($cerobongs);
                $liveData['collector_diagnostics_by_cerobong'] = $this->buildCollectorDiagnosticsByCerobong($cerobongs);

                if ($this->hasRecentPipelineFailures($cerobongs)) {
                    $meta['data_status'] = 'degraded';
                    $meta['error_code'] = 'pipeline_unavailable';
                }

                Cache::put('dashboard:live:last_successful_at', $lastUpdated, now()->addDay());
                $meta['last_successful_at'] = $lastUpdated;
            } catch (\Throwable $exception) {
                $meta['data_status'] = 'degraded';
                $meta['error_code'] = 'qdb_unavailable';

                Log::warning('Dashboard live endpoint degraded: qdb unavailable', [
                    'message' => $exception->getMessage(),
                ]);
            }

            return response()->json([
                'success' => true,
                'data' => $liveData,
                'meta' => $meta,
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

    public function realtime(): JsonResponse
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

    public function status(): JsonResponse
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
                    'collector_diagnostics' => $this->buildCollectorDiagnosticsForStack($cerobong->stack_id),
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

    private function mapCerobongsForDashboard(Collection $cerobongs): array
    {
        $cerobongsData = [];

        foreach ($cerobongs as $cerobong) {
            $params = [];

            foreach ($cerobong->parameters as $parameter) {
                $params[] = [
                    'code' => $parameter->code,
                    'name' => $parameter->name,
                    'threshold' => $parameter->threshold,
                    'unit' => $parameter->unit,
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

        return $cerobongsData;
    }

    private function buildMaintenanceAlerts(Collection $cerobongs): array
    {
        $alerts = [];

        foreach ($cerobongs as $cerobong) {
            if (! $cerobong->is_under_maintenance) {
                continue;
            }

            $alerts[] = [
                'cerobong' => $cerobong->code,
                'message' => "Sedang maintenance sampai {$cerobong->maintenance_to->format('Y-m-d H:i')}",
                'type' => 'maintenance',
            ];
        }

        return $alerts;
    }

    private function getLatestReadingsForAllCerobongs(Collection $cerobongs): array
    {
        $readings = [];
        $parameters = [
            'SO2', 'NOx', 'O2', 'PM', 'Hg', 'CO2', 'Laju_alir',
            'NO', 'NO2', 'CO', 'Flow', 'Temp', 'Humidity', 'Pressure',
        ];

        // OPTIMIZED: Single query for all cerobongs using DISTINCT ON with composite key
        // Previous approach: N queries (1 per cerobong) = N+1 query pattern
        // New approach: 1 query using WHERE IN for all stack_ids = 67-90% query reduction
        $stackIds = $cerobongs->pluck('stack_id')->unique()->toArray();

        if (count($stackIds) === 0) {
            return $readings;
        }

        $allLatestData = DB::connection('pgsql_qdb')
            ->table('data_realtime')
            ->selectRaw('DISTINCT ON (stack_id, parameter_code) stack_id, parameter_code, value_final, transformation_status, waktu')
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

                if ($data && $data->transformation_status === 'ok' && $data->value_final !== null) {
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

    private function buildUnknownSensorStatusMap(Collection $cerobongs): array
    {
        $statusByCerobong = [];

        foreach ($cerobongs as $cerobong) {
            $statusByCerobong[$cerobong->code] = [
                'sensor_status' => 'unknown',
                'last_sensor_reading_at' => null,
                'sensor_stale_seconds' => null,
                'transformation_status' => 'unknown',
            ];
        }

        return $statusByCerobong;
    }

    private function buildSensorStatusByCerobong(Collection $cerobongs): array
    {
        $statusByCerobong = $this->buildUnknownSensorStatusMap($cerobongs);
        $stackIds = $cerobongs->pluck('stack_id')->filter()->unique()->values()->all();

        if (count($stackIds) === 0) {
            return $statusByCerobong;
        }

        $latestByStackId = DB::connection('pgsql_qdb')
            ->table('data_realtime')
            ->selectRaw("
                stack_id,
                MAX(waktu) as last_sensor_reading_at,
                BOOL_OR(transformation_status = 'failed' AND waktu >= ?) as has_failed_transform
            ")
            ->whereIn('stack_id', $stackIds)
            ->groupBy('stack_id')
            ->addBinding(now()->subSeconds(self::SENSOR_OFFLINE_THRESHOLD_SECONDS), 'select')
            ->get()
            ->keyBy('stack_id');

        $now = now();

        foreach ($cerobongs as $cerobong) {
            $latest = $latestByStackId->get($cerobong->stack_id);

            if (! $latest?->last_sensor_reading_at) {
                continue;
            }

            $lastReadingAt = Carbon::parse($latest->last_sensor_reading_at);
            $staleSeconds = $lastReadingAt->diffInSeconds($now);
            $status = $staleSeconds <= self::SENSOR_OFFLINE_THRESHOLD_SECONDS ? 'connected' : 'disconnected';

            $statusByCerobong[$cerobong->code] = [
                'sensor_status' => $status,
                'last_sensor_reading_at' => $lastReadingAt->toIso8601String(),
                'sensor_stale_seconds' => $staleSeconds,
                'transformation_status' => $latest->has_failed_transform ? 'failed' : 'ok',
            ];
        }

        return $statusByCerobong;
    }

    private function buildCollectorDiagnosticsByCerobong(Collection $cerobongs): array
    {
        $diagnostics = [];

        foreach ($cerobongs as $cerobong) {
            $diagnostics[$cerobong->code] = $this->buildCollectorDiagnosticsForStack($cerobong->stack_id);
        }

        return $diagnostics;
    }

    private function buildCollectorDiagnosticsForStack(?string $stackId): array
    {
        if ($stackId === null || $stackId === '') {
            return [
                'has_recent_instability' => false,
                'unstable_parameters' => [],
            ];
        }

        $recentWindow = now()->subMinutes(5);

        $recentStats = DB::connection('pgsql_qdb')
            ->table('data_realtime')
            ->selectRaw("
                parameter_code,
                SUM(CASE WHEN transformation_status = 'failed' THEN 1 ELSE 0 END) as failed_count,
                SUM(CASE WHEN transformation_status = 'ok' THEN 1 ELSE 0 END) as ok_count,
                MAX(waktu) as latest_event_at,
                MAX(CASE WHEN transformation_status = 'ok' THEN waktu END) as latest_ok_at,
                MAX(CASE WHEN transformation_status = 'failed' THEN waktu END) as latest_failed_at
            ")
            ->where('stack_id', $stackId)
            ->where('waktu', '>=', $recentWindow)
            ->groupBy('parameter_code')
            ->get();

        if ($recentStats->isEmpty()) {
            return [
                'has_recent_instability' => false,
                'unstable_parameters' => [],
            ];
        }

        $latestStatusByParameter = DB::connection('pgsql_qdb')
            ->table('data_realtime')
            ->selectRaw('DISTINCT ON (parameter_code) parameter_code, transformation_status, waktu')
            ->where('stack_id', $stackId)
            ->where('waktu', '>=', $recentWindow)
            ->orderBy('parameter_code')
            ->orderBy('waktu', 'desc')
            ->get()
            ->keyBy('parameter_code');

        $unstableParameters = $recentStats
            ->map(function ($stat) use ($latestStatusByParameter): ?array {
                $failedCount = (int) ($stat->failed_count ?? 0);
                $okCount = (int) ($stat->ok_count ?? 0);

                if ($failedCount === 0) {
                    return null;
                }

                $latest = $latestStatusByParameter->get($stat->parameter_code);
                $latestStatus = $latest->transformation_status ?? 'unknown';
                $stability = $latestStatus === 'failed'
                    ? 'failing'
                    : ($okCount > 0 ? 'recovering' : 'unstable');

                return [
                    'parameter_code' => $stat->parameter_code,
                    'latest_status' => $latestStatus,
                    'stability' => $stability,
                    'recent_failed_count' => $failedCount,
                    'recent_ok_count' => $okCount,
                    'latest_event_at' => $stat->latest_event_at
                        ? Carbon::parse($stat->latest_event_at)->toIso8601String()
                        : null,
                    'latest_ok_at' => $stat->latest_ok_at
                        ? Carbon::parse($stat->latest_ok_at)->toIso8601String()
                        : null,
                    'latest_failed_at' => $stat->latest_failed_at
                        ? Carbon::parse($stat->latest_failed_at)->toIso8601String()
                        : null,
                ];
            })
            ->filter()
            ->sortByDesc('latest_event_at')
            ->values()
            ->all();

        return [
            'has_recent_instability' => count($unstableParameters) > 0,
            'unstable_parameters' => $unstableParameters,
        ];
    }

    private function getLatestParameterData(string $stackId, string $parameterCode): ?array
    {
        $data = DB::connection('pgsql_qdb')
            ->table('data_realtime')
            ->select('value_final', 'transformation_status', 'waktu')
            ->where('stack_id', $stackId)
            ->where('parameter_code', $parameterCode)
            ->orderBy('waktu', 'desc')
            ->first();

        if (! $data || $data->transformation_status !== 'ok' || $data->value_final === null) {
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

    private function roundNullableParameterValue(string $parameterCode, mixed $value): ?float
    {
        if ($value === null) {
            return null;
        }

        return $this->roundParameterValue($parameterCode, (float) $value);
    }

    public function raw(): JsonResponse
    {
        $cerobongs = Cache::remember('dashboard:raw:cerobongs', now()->addMinute(), function () {
            return Cerobong::with('parameters')->get();
        });

        $readings = $this->getLatestRawReadingsForCerobongs($cerobongs);

        return response()->json([
            'success' => true,
            'data' => [
                'cerobongs' => $cerobongs,
                'readings' => $readings,
            ],
        ]);
    }

    private function getLatestRawReadingsForCerobongs(Collection $cerobongs): array
    {
        $readings = [];
        $stackIds = $cerobongs->pluck('stack_id')->filter()->unique()->values()->all();

        foreach ($cerobongs as $cerobong) {
            $readings[$cerobong->code] = [];
            foreach (self::DASHBOARD_PARAMETERS as $parameterCode) {
                $readings[$cerobong->code][$parameterCode] = null;
            }
        }

        if (count($stackIds) === 0) {
            return $readings;
        }

        $latestRows = DB::connection('pgsql_qdb')
            ->table('data_realtime')
            ->selectRaw('DISTINCT ON (stack_id, parameter_code) stack_id, parameter_code, value, value_normalisasi, value_correction, value_final, transformation_status, waktu')
            ->whereIn('stack_id', $stackIds)
            ->whereIn('parameter_code', self::DASHBOARD_PARAMETERS)
            ->orderBy('stack_id')
            ->orderBy('parameter_code')
            ->orderBy('waktu', 'desc')
            ->get()
            ->groupBy('stack_id');

        foreach ($cerobongs as $cerobong) {
            $stackData = $latestRows->get($cerobong->stack_id, collect())->keyBy('parameter_code');

            foreach (self::DASHBOARD_PARAMETERS as $parameterCode) {
                $data = $stackData->get($parameterCode);

                if (! $data) {
                    continue;
                }

                $readings[$cerobong->code][$parameterCode] = [
                    'value_raw' => $this->roundNullableParameterValue($parameterCode, $data->value),
                    'value_normalisasi' => $this->roundNullableParameterValue($parameterCode, $data->value_normalisasi),
                    'value_correction' => $this->roundNullableParameterValue($parameterCode, $data->value_correction),
                    'value_final' => $this->roundNullableParameterValue($parameterCode, $data->value_final),
                    'transformation_status' => $data->transformation_status,
                    'waktu' => $data->waktu,
                ];
            }
        }

        return $readings;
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
    public function sparklineData(Request $request): JsonResponse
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
            $cacheKey = "sparkline:{$stackId}:".md5(json_encode($parameters)).":{$minutes}:{$resolution}";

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
     * @param  string  $stackId  Stack identifier
     * @param  array  $parameters  Array of parameter codes
     * @param  \Carbon\CarbonInterface  $from  Start time
     * @param  \Carbon\CarbonInterface  $to  End time
     * @param  string  $resolution  "raw" or "5min"
     * @return array Associative array with parameter codes as keys
     */
    private function fetchSparklineData(string $stackId, array $parameters,
        \Carbon\CarbonInterface $from, \Carbon\CarbonInterface $to, string $resolution): array
    {
        if ($resolution === '5min') {
            $results = \App\Models\SensorData::query()
                ->select('parameter_code', DB::raw('avg_value as value_final'), 'waktu')
                ->where('stack_id', $stackId)
                ->whereIn('parameter_code', $parameters)
                ->whereBetween('waktu', [$from, $to])
                ->orderBy('waktu', 'asc')
                ->get();
        } else {
            $results = DB::connection('pgsql_qdb')
                ->table('data_realtime')
                ->select('parameter_code', 'value_final', 'waktu')
                ->where('stack_id', $stackId)
                ->whereIn('parameter_code', $parameters)
                ->whereBetween('waktu', [$from, $to])
                ->where('transformation_status', 'ok')
                ->whereNotNull('value_final')
                ->orderBy('waktu', 'asc')
                ->get();
        }

        $sparklineData = [];
        foreach ($parameters as $param) {
            $paramData = $results->where('parameter_code', $param);

            $sparklineData[$param] = [
                'values' => $paramData->pluck('value_final')->map(fn ($v) => $this->roundParameterValue($param, $v)
                )->toArray(),
                'timestamps' => $paramData->pluck('waktu')->toArray(),
            ];
        }

        return $sparklineData;
    }

    private function hasRecentPipelineFailures(Collection $cerobongs): bool
    {
        $stackIds = $cerobongs->pluck('stack_id')->filter()->unique()->values()->all();

        if (count($stackIds) === 0) {
            return false;
        }

        return DB::connection('pgsql_qdb')
            ->table('data_realtime')
            ->whereIn('stack_id', $stackIds)
            ->where('transformation_status', 'failed')
            ->where('waktu', '>=', now()->subSeconds(self::SENSOR_OFFLINE_THRESHOLD_SECONDS))
            ->exists();
    }
}
