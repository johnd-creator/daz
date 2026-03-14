<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TrendingService
{
    private array $parameters = ['SO2', 'NOx', 'O2', 'PM', 'Hg', 'CO2', 'Laju_alir'];

    public function getTrendingData(
        string $stackId,
        array $parameters,
        string $from,
        string $to,
        string $resolution,
        bool $useCache = true
    ): array {
        $cacheKey = $this->generateCacheKey($stackId, $parameters, $from, $to, $resolution);

        if ($useCache && Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $table = $this->selectTableByResolution($resolution);

        $data = $this->fetchDataFromTable($table, $stackId, $parameters, $from, $to);

        $totalPoints = count($data);

        if ($totalPoints > 1000) {
            $data = $this->downsampleData($data, 1000);
        }

        $grouped = $this->groupByParameter($data);

        $result = [
            'data' => $grouped,
            'total_points' => $totalPoints,
            'table_used' => $table,
        ];

        if ($useCache) {
            Cache::put($cacheKey, $result, now()->addMinutes(5));
        }

        return $result;
    }

    public function refreshMaterializedView(string $view): void
    {
        $sql = "REFRESH MATERIALIZED VIEW CONCURRENTLY {$view}";
        DB::connection('pgsql_qdb')->statement($sql);
    }

    public function clearTrendingCache(?string $stackId = null): void
    {
        if ($stackId) {
            $pattern = "trending:{$stackId}:*";
        } else {
            $pattern = 'trending:*';
        }

        Cache::forget($pattern);
    }

    public function selectTableByResolution(string $resolution): string
    {
        return match ($resolution) {
            'raw' => 'data_realtime',
            '5min' => 'mv_trending_5min',
            '1hour' => 'mv_hourly_avg',
            '1day' => 'mv_daily_avg',
            default => 'data_realtime',
        };
    }

    private function fetchDataFromTable(
        string $table,
        string $stackId,
        array $parameters,
        string $from,
        string $to
    ): array {
        $query = DB::connection('pgsql_qdb')
            ->table($table)
            ->where('stack_id', $stackId)
            ->whereIn('parameter_code', $parameters)
            ->whereBetween('waktu', [$from, $to])
            ->orderBy('waktu', 'asc');

        try {
            return $query->get()->toArray();
        } catch (\Exception $e) {
            // Fallback: Jika materialized view belum dibuat, gunakan data_realtime langsung
            if (in_array($table, ['mv_hourly_avg', 'mv_daily_avg'])) {
                \Log::warning("Materialized view $table not found, falling back to data_realtime");
                
                // Build query based on resolution
                $aggFunction = match($table) {
                    'mv_hourly_avg' => "DATE_TRUNC('hour', waktu)",
                    'mv_daily_avg' => "DATE(waktu)",
                    default => 'waktu'
                };
                
                $fallbackQuery = DB::connection('pgsql_qdb')
                    ->table('data_realtime')
                    ->select([
                        "$aggFunction as waktu",
                        'parameter_code',
                        'stack_id',
                        DB::raw('AVG(value_final) as avg_value'),
                        DB::raw('MIN(value_final) as min_value'),
                        DB::raw('MAX(value_final) as max_value'),
                        DB::raw('STDDEV(value_final) as stddev_value'),
                        DB::raw('COUNT(*) as count')
                    ])
                    ->where('stack_id', $stackId)
                    ->whereIn('parameter_code', $parameters)
                    ->whereBetween('waktu', [$from, $to])
                    ->groupBy('waktu', 'parameter_code', 'stack_id')
                    ->orderBy('waktu', 'asc');
                
                return $fallbackQuery->get()->toArray();
            }
            
            throw $e;
        }
    }

    private function downsampleData(array $data, int $maxPoints): array
    {
        if (count($data) <= $maxPoints) {
            return $data;
        }

        $bucketSize = ceil(count($data) / $maxPoints);
        $downsampled = [];

        for ($i = 0; $i < count($data); $i += $bucketSize) {
            $bucket = array_slice($data, $i, $bucketSize);

            $avgValue = collect($bucket)->avg('avg_value');

            $downsampled[] = [
                'parameter_code' => $bucket[0]['parameter_code'],
                'stack_id' => $bucket[0]['stack_id'],
                'waktu' => $bucket[0]['waktu'],
                'avg_value' => round($avgValue, 2),
            ];
        }

        return $downsampled;
    }

    private function groupByParameter(array $data): array
    {
        $grouped = [];
        $timestamps = [];

        foreach ($data as $row) {
            // Handle both array and object
            if (is_object($row)) {
                $param = $row->parameter_code ?? $row->parameter_code ?? null;
                $value = $row->avg_value ?? $row->value ?? $row->value_final ?? null;
                $waktu = $row->waktu ?? $row->waktu ?? null;
            } else {
                $param = $row['parameter_code'] ?? null;
                $value = $row['avg_value'] ?? $row['value'] ?? $row['value_final'] ?? null;
                $waktu = $row['waktu'] ?? null;
            }

            if ($param === null) {
                continue;
            }

            if (! isset($grouped[$param])) {
                $grouped[$param] = [];
            }

            $grouped[$param][] = round((float) $value, 2);

            if ($waktu !== null && ! in_array($waktu, $timestamps)) {
                $timestamps[] = $waktu;
            }
        }

        sort($timestamps);

        return array_merge(['timestamps' => $timestamps], $grouped);
    }

    public function generateCacheKey(
        string $stackId,
        array $parameters,
        string $from,
        string $to,
        string $resolution
    ): string {
        $paramsHash = md5(json_encode([
            'stack_id' => $stackId,
            'parameters' => $parameters,
            'from' => $from,
            'to' => $to,
            'resolution' => $resolution,
        ]));

        return "trending:{$stackId}:{$paramsHash}";
    }
}
