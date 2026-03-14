<?php

namespace App\Services;

use App\Models\Cerobong;
use App\Models\Parameter;
use App\Models\SensorData;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrendingService
{
    private const MAX_POINTS_PER_SERIES = 1000;

    /**
     * @var array<string, string>
     */
    private const DEFAULT_PARAMETER_COLORS = [
        'SO2' => '#ef4444',
        'NOx' => '#f97316',
        'O2' => '#3b82f6',
        'PM' => '#8b5cf6',
        'Hg' => '#06b6d4',
        'CO2' => '#10b981',
        'Laju_alir' => '#ec4899',
    ];

    public function getOptions(): array
    {
        $cerobongs = Cerobong::query()
            ->active()
            ->with([
                'parameters' => function ($query): void {
                    $query->active()
                        ->orderBy('code');
                },
            ])
            ->orderBy('code')
            ->get();

        return [
            'cerobongs' => $cerobongs->map(function (Cerobong $cerobong): array {
                return [
                    'id' => $cerobong->id,
                    'code' => $cerobong->code,
                    'name' => $cerobong->name,
                    'stack_id' => $cerobong->stack_id,
                    'status' => $cerobong->status,
                    'parameters' => $cerobong->parameters->map(
                        fn (Parameter $parameter): array => $this->formatParameterMetadata($parameter)
                    )->values()->all(),
                ];
            })->values()->all(),
            'default_stack_id' => $cerobongs->first()?->stack_id,
        ];
    }

    public function getTrendingData(
        string $stackId,
        array $parameters,
        string $from,
        string $to,
        string $resolution,
        bool $useCache = true
    ): array {
        $normalizedFrom = $this->normalizeBoundary($from, false);
        $normalizedTo = $this->normalizeBoundary($to, true);
        [$cerobong, $resolvedParameters] = $this->resolveContext($stackId, $parameters);

        $formulaSignature = $this->buildFormulaSignature($resolvedParameters);
        $cacheKey = $this->generateCacheKey(
            $stackId,
            $resolvedParameters->pluck('code')->all(),
            $normalizedFrom,
            $normalizedTo,
            $resolution,
            $formulaSignature
        );

        if ($useCache) {
            $cached = Cache::get($cacheKey);

            if (is_array($cached)) {
                return $cached;
            }
        }

        $result = match ($resolution) {
            'raw' => $this->buildRawTrendingData($cerobong, $resolvedParameters, $normalizedFrom, $normalizedTo),
            '1hour', '1day', '5min' => $this->buildAggregatedTrendingData($cerobong, $resolvedParameters, $normalizedFrom, $normalizedTo, $resolution),
            default => $this->buildAggregatedTrendingData($cerobong, $resolvedParameters, $normalizedFrom, $normalizedTo, '5min'),
        };

        if ($useCache) {
            Cache::put($cacheKey, $result, now()->addMinutes(5));
        }

        return $result;
    }

    public function getStatistics(
        string $stackId,
        array $parameters,
        string $from,
        string $to,
        string $resolution
    ): array {
        $dataset = $this->getTrendingData($stackId, $parameters, $from, $to, $resolution, false);
        $statistics = [];

        foreach ($dataset['series'] as $series) {
            $values = collect($series['points'])
                ->pluck('value')
                ->filter(fn ($value): bool => $value !== null)
                ->map(fn ($value): float => (float) $value)
                ->values();

            $statistics[$series['parameter_code']] = $this->calculateSeriesStatistics($values);
        }

        return [
            'data' => $statistics,
            'data_source' => $dataset['data_source'],
        ];
    }

    public function compare(
        string $stackId,
        array $parameters,
        string $period1Start,
        string $period1End,
        string $period2Start,
        string $period2End,
        string $resolution
    ): array {
        $period1Data = $this->getTrendingData($stackId, $parameters, $period1Start, $period1End, $resolution, false);
        $period2Data = $this->getTrendingData($stackId, $parameters, $period2Start, $period2End, $resolution, false);

        $period1Series = collect($period1Data['series'])->keyBy('parameter_code');
        $period2Series = collect($period2Data['series'])->keyBy('parameter_code');
        $comparison = [];

        foreach ($period1Series->keys()->merge($period2Series->keys())->unique()->values() as $parameterCode) {
            $period1Values = collect($period1Series->get($parameterCode, ['points' => []])['points'])
                ->pluck('value')
                ->map(fn ($value): float => (float) $value)
                ->values();
            $period2Values = collect($period2Series->get($parameterCode, ['points' => []])['points'])
                ->pluck('value')
                ->map(fn ($value): float => (float) $value)
                ->values();

            $period1Stats = $this->calculateBasicStats($period1Values);
            $period2Stats = $this->calculateBasicStats($period2Values);

            $difference = $period2Stats['avg'] - $period1Stats['avg'];
            $percentage = $period1Stats['avg'] !== 0.0
                ? (($period2Stats['avg'] - $period1Stats['avg']) / $period1Stats['avg']) * 100
                : 0.0;

            $comparison[$parameterCode] = [
                'period1' => $period1Stats,
                'period2' => $period2Stats,
                'difference' => [
                    'avg' => round($difference, 4),
                    'min' => round($period2Stats['min'] - $period1Stats['min'], 4),
                    'max' => round($period2Stats['max'] - $period1Stats['max'], 4),
                    'percentage' => round($percentage, 2).'%',
                ],
            ];
        }

        return [
            'data' => $comparison,
            'data_source' => $period1Data['data_source'],
        ];
    }

    public function clearTrendingCache(?string $stackId = null): void
    {
        if ($stackId !== null) {
            $cacheVersionKey = $this->getStackVersionCacheKey($stackId);
            Cache::add($cacheVersionKey, 1, now()->addDays(30));
            Cache::increment($cacheVersionKey);

            return;
        }

        $globalVersionKey = $this->getGlobalVersionCacheKey();
        Cache::add($globalVersionKey, 1, now()->addDays(30));
        Cache::increment($globalVersionKey);
    }

    public function selectDataSourceByResolution(string $resolution): string
    {
        return $resolution === 'raw' ? 'qdb_value_final' : 'sensor_data';
    }

    public function generateCacheKey(
        string $stackId,
        array $parameters,
        string $from,
        string $to,
        string $resolution,
        ?string $formulaSignature = null
    ): string {
        $normalizedParameters = array_values($parameters);
        sort($normalizedParameters);

        $paramsHash = md5(json_encode([
            'stack_id' => $stackId,
            'parameters' => $normalizedParameters,
            'from' => $from,
            'to' => $to,
            'resolution' => $resolution,
            'formula_signature' => $formulaSignature,
            'stack_version' => $this->getCacheVersion($stackId),
            'global_version' => Cache::get($this->getGlobalVersionCacheKey(), 1),
        ]));

        return "trending:{$stackId}:{$paramsHash}";
    }

    /**
     * @return array{0: Cerobong, 1: Collection<int, Parameter>}
     */
    private function resolveContext(string $stackId, array $requestedParameters): array
    {
        $cerobong = Cerobong::query()
            ->with([
                'parameters' => function ($query): void {
                    $query->active()
                        ->orderBy('code');
                },
            ])
            ->where('stack_id', $stackId)
            ->first();

        if (! $cerobong) {
            throw ValidationException::withMessages([
                'stack_id' => ['Cerobong tidak ditemukan untuk trending.'],
            ]);
        }

        $requestedCodes = collect($requestedParameters)
            ->filter(fn ($code): bool => is_string($code) && $code !== '')
            ->unique()
            ->values();

        $resolvedParameters = $cerobong->parameters
            ->whereIn('code', $requestedCodes)
            ->values();

        if ($resolvedParameters->isEmpty()) {
            throw ValidationException::withMessages([
                'parameters' => ['Parameter yang dipilih tidak aktif untuk cerobong ini.'],
            ]);
        }

        $invalidParameters = $requestedCodes
            ->diff($resolvedParameters->pluck('code'))
            ->values();

        if ($invalidParameters->isNotEmpty()) {
            throw ValidationException::withMessages([
                'parameters' => [
                    'Parameter tidak aktif untuk cerobong ini: '.$invalidParameters->implode(', '),
                ],
            ]);
        }

        return [$cerobong, $resolvedParameters];
    }

    private function buildRawTrendingData(
        Cerobong $cerobong,
        Collection $parameters,
        string $from,
        string $to
    ): array {
        $rows = DB::connection('pgsql_qdb')
            ->table('data_realtime')
            ->select('parameter_code', 'value_final', 'waktu')
            ->where('stack_id', $cerobong->stack_id)
            ->whereIn('parameter_code', $parameters->pluck('code')->all())
            ->whereBetween('waktu', [$from, $to])
            ->where('transformation_status', 'ok')
            ->whereNotNull('value_final')
            ->orderBy('waktu', 'asc')
            ->get();

        $rowsByParameter = $rows->groupBy('parameter_code');
        $series = [];
        $totalPoints = 0;

        foreach ($parameters as $parameter) {
            $points = [];
            $parameterRows = $rowsByParameter->get($parameter->code, collect());
            $totalPoints += $parameterRows->count();

            foreach ($parameterRows as $row) {
                $points[] = [
                    'timestamp' => $this->formatTimestamp((string) $row->waktu),
                    'value' => round((float) ($row->value_final ?? 0), 4),
                ];
            }

            $series[] = $this->buildSeriesPayload(
                $parameter,
                $this->downsamplePoints($points)
            );
        }

        return [
            'series' => $series,
            'total_points' => $totalPoints,
            'data_source' => 'qdb_value_final',
        ];
    }

    private function buildAggregatedTrendingData(
        Cerobong $cerobong,
        Collection $parameters,
        string $from,
        string $to,
        string $resolution
    ): array {
        $rows = SensorData::query()
            ->select('parameter_code', 'avg_value', 'min_value', 'max_value', 'count', 'waktu')
            ->byStack($cerobong->stack_id)
            ->byParameters($parameters->pluck('code')->all())
            ->byDateRange($from, $to)
            ->orderBy('waktu', 'asc')
            ->get();

        $totalPoints = $rows->count();
        $rowsByParameter = $rows->groupBy('parameter_code');
        $series = [];

        foreach ($parameters as $parameter) {
            $parameterRows = $rowsByParameter->get($parameter->code, collect());

            if ($resolution === '5min') {
                $points = $parameterRows->map(function (SensorData $row): array {
                    return [
                        'timestamp' => $this->formatTimestamp($row->waktu),
                        'value' => round((float) $row->avg_value, 4),
                    ];
                })->values()->all();
            } else {
                $points = $this->aggregateSensorDataRows($parameterRows, $resolution);
            }

            $series[] = $this->buildSeriesPayload(
                $parameter,
                $this->downsamplePoints($points)
            );
        }

        return [
            'series' => $series,
            'total_points' => $totalPoints,
            'data_source' => 'sensor_data',
        ];
    }

    /**
     * @return array<int, array{timestamp: string, value: float}>
     */
    private function aggregateSensorDataRows(Collection $rows, string $resolution): array
    {
        return $rows
            ->groupBy(function (SensorData $row) use ($resolution): string {
                $timestamp = CarbonImmutable::parse($row->waktu);

                return $resolution === '1day'
                    ? $timestamp->startOfDay()->toIso8601String()
                    : $timestamp->startOfHour()->toIso8601String();
            })
            ->map(function (Collection $bucketRows, string $bucket): array {
                $weightedTotal = $bucketRows->sum(
                    fn (SensorData $row): float => (float) $row->avg_value * max((int) $row->count, 1)
                );
                $countTotal = max($bucketRows->sum(fn (SensorData $row): int => max((int) $row->count, 1)), 1);

                return [
                    'timestamp' => $bucket,
                    'value' => round($weightedTotal / $countTotal, 4),
                ];
            })
            ->sortBy('timestamp')
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array{timestamp: string, value: float}>  $points
     * @return array<int, array{timestamp: string, value: float}>
     */
    private function downsamplePoints(array $points): array
    {
        if (count($points) <= self::MAX_POINTS_PER_SERIES) {
            return $points;
        }

        $bucketSize = (int) ceil(count($points) / self::MAX_POINTS_PER_SERIES);
        $downsampled = [];

        for ($index = 0; $index < count($points); $index += $bucketSize) {
            $bucket = array_slice($points, $index, $bucketSize);
            $averageValue = collect($bucket)->avg('value');

            $downsampled[] = [
                'timestamp' => $bucket[0]['timestamp'],
                'value' => round((float) $averageValue, 4),
            ];
        }

        return $downsampled;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSeriesPayload(Parameter $parameter, array $points): array
    {
        return [
            'parameter_code' => $parameter->code,
            'name' => $parameter->name,
            'unit' => $parameter->unit,
            'color' => $parameter->color ?: (self::DEFAULT_PARAMETER_COLORS[$parameter->code] ?? '#94a3b8'),
            'threshold' => $parameter->threshold !== null ? (float) $parameter->threshold : null,
            'points' => $points,
        ];
    }

    private function calculateSeriesStatistics(Collection $values): array
    {
        if ($values->isEmpty()) {
            return [
                'count' => 0,
                'avg' => null,
                'min' => null,
                'max' => null,
                'stddev' => null,
                'percentile' => [
                    'p25' => null,
                    'p50' => null,
                    'p75' => null,
                    'p90' => null,
                    'p95' => null,
                ],
            ];
        }

        $sortedValues = $values->sort()->values();
        $count = $sortedValues->count();
        $mean = $sortedValues->avg();
        $variance = $count > 1
            ? $sortedValues->sum(fn (float $value): float => ($value - $mean) ** 2) / $count
            : 0.0;

        return [
            'count' => $count,
            'avg' => round((float) $mean, 4),
            'min' => round((float) $sortedValues->first(), 4),
            'max' => round((float) $sortedValues->last(), 4),
            'stddev' => round(sqrt($variance), 4),
            'percentile' => [
                'p25' => $this->percentile($sortedValues, 25),
                'p50' => $this->percentile($sortedValues, 50),
                'p75' => $this->percentile($sortedValues, 75),
                'p90' => $this->percentile($sortedValues, 90),
                'p95' => $this->percentile($sortedValues, 95),
            ],
        ];
    }

    /**
     * @return array{avg: float, min: float, max: float, count: int}
     */
    private function calculateBasicStats(Collection $values): array
    {
        if ($values->isEmpty()) {
            return [
                'avg' => 0.0,
                'min' => 0.0,
                'max' => 0.0,
                'count' => 0,
            ];
        }

        return [
            'avg' => round((float) $values->avg(), 4),
            'min' => round((float) $values->min(), 4),
            'max' => round((float) $values->max(), 4),
            'count' => $values->count(),
        ];
    }

    private function percentile(Collection $sortedValues, int $percent): ?float
    {
        if ($sortedValues->isEmpty()) {
            return null;
        }

        $index = (int) ceil(($percent / 100) * $sortedValues->count()) - 1;
        $clampedIndex = max(min($index, $sortedValues->count() - 1), 0);

        return round((float) $sortedValues[$clampedIndex], 4);
    }

    private function formatParameterMetadata(Parameter $parameter): array
    {
        return [
            'code' => $parameter->code,
            'name' => $parameter->name,
            'unit' => $parameter->unit,
            'color' => $parameter->color ?: (self::DEFAULT_PARAMETER_COLORS[$parameter->code] ?? '#94a3b8'),
            'threshold' => $parameter->threshold !== null ? (float) $parameter->threshold : null,
        ];
    }

    private function buildFormulaSignature(Collection $parameters): string
    {
        return md5($parameters->map(function (Parameter $parameter): string {
            return implode('|', [
                (string) $parameter->id,
                (string) $parameter->updated_at,
                (string) $parameter->legacy_normalization_enabled,
                (string) $parameter->legacy_normalize_formula,
                (string) $parameter->legacy_maintenance_enabled,
                (string) $parameter->normalize,
                (string) $parameter->adjust,
                (string) $parameter->constant,
                (string) $parameter->correction,
                (string) $parameter->formula,
            ]);
        })->implode(';'));
    }

    private function formatTimestamp(string|\DateTimeInterface $timestamp): string
    {
        return CarbonImmutable::parse($timestamp)->toIso8601String();
    }

    private function normalizeBoundary(string $value, bool $isEnd): string
    {
        $boundary = CarbonImmutable::parse($value);

        if (strlen(trim($value)) <= 10) {
            $boundary = $isEnd ? $boundary->endOfDay() : $boundary->startOfDay();
        }

        return $boundary->toDateTimeString();
    }

    private function getCacheVersion(string $stackId): int
    {
        return (int) Cache::get($this->getStackVersionCacheKey($stackId), 1);
    }

    private function getStackVersionCacheKey(string $stackId): string
    {
        return "trending:version:{$stackId}";
    }

    private function getGlobalVersionCacheKey(): string
    {
        return 'trending:version:global';
    }
}
