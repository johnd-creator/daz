<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\TrendingCompareRequest;
use App\Http\Requests\Api\V1\TrendingDataRequest;
use App\Http\Requests\Api\V1\TrendingStatisticsRequest;
use App\Http\Resources\TrendingCompareResource;
use App\Http\Resources\TrendingDataResource;
use App\Http\Resources\TrendingStatisticsResource;
use App\Services\TrendingService;
use Illuminate\Support\Facades\DB;

class TrendingController extends Controller
{
    private TrendingService $trendingService;

    public function __construct(TrendingService $trendingService)
    {
        $this->trendingService = $trendingService;
    }

    public function index(TrendingDataRequest $request)
    {
        $startTime = microtime(true);

        $result = $this->trendingService->getTrendingData(
            $request->stack_id,
            $request->getParameters(),
            $request->from,
            $request->to,
            $request->getResolution(),
            true
        );

        $executionTime = (microtime(true) - $startTime) * 1000;

        $response = [
            'data' => $result['data'],
            'meta' => [
                'stack_id' => $request->stack_id,
                'parameters' => $request->getParameters(),
                'from' => $request->from,
                'to' => $request->to,
                'resolution' => $request->getResolution(),
                'total_points' => $result['total_points'],
                'table_used' => $result['table_used'],
                'execution_time_ms' => round($executionTime, 2),
            ],
        ];

        return (new TrendingDataResource($response))->response();
    }

    public function compare(TrendingCompareRequest $request)
    {
        $startTime = microtime(true);

        $period1Data = $this->trendingService->getTrendingData(
            $request->stack_id,
            $request->getParameters(),
            $request->period1_start,
            $request->period1_end,
            $request->getResolution(),
            false
        );

        $period2Data = $this->trendingService->getTrendingData(
            $request->stack_id,
            $request->getParameters(),
            $request->period2_start,
            $request->period2_end,
            $request->getResolution(),
            false
        );

        $comparison = $this->calculateComparison($period1Data, $period2Data);

        $executionTime = (microtime(true) - $startTime) * 1000;

        $response = [
            'data' => $comparison,
            'meta' => [
                'stack_id' => $request->stack_id,
                'parameters' => $request->getParameters(),
                'period1' => [
                    'from' => $request->period1_start,
                    'to' => $request->period1_end,
                ],
                'period2' => [
                    'from' => $request->period2_start,
                    'to' => $request->period2_end,
                ],
                'resolution' => $request->getResolution(),
                'execution_time_ms' => round($executionTime, 2),
            ],
        ];

        return (new TrendingCompareResource($response))->response();
    }

    public function statistics(TrendingStatisticsRequest $request)
    {
        $startTime = microtime(true);

        $statistics = $this->fetchStatistics(
            $request->stack_id,
            $request->getParameters(),
            $request->from,
            $request->to
        );

        $executionTime = (microtime(true) - $startTime) * 1000;

        $response = [
            'data' => $statistics,
            'meta' => [
                'stack_id' => $request->stack_id,
                'parameters' => $request->getParameters(),
                'from' => $request->from,
                'to' => $request->to,
                'execution_time_ms' => round($executionTime, 2),
            ],
        ];

        return (new TrendingStatisticsResource($response))->response();
    }

    private function calculateComparison(array $period1Data, array $period2Data): array
    {
        $comparison = [];

        $parameters = array_keys($period1Data['data']);
        $timestampsKey = 'timestamps';

        foreach ($parameters as $param) {
            if ($param === $timestampsKey) {
                continue;
            }

            $period1Values = $period1Data['data'][$param] ?? [];
            $period2Values = $period2Data['data'][$param] ?? [];

            $period1Stats = $this->calculateBasicStats($period1Values);
            $period2Stats = $this->calculateBasicStats($period2Values);

            $diffAvg = $period2Stats['avg'] - $period1Stats['avg'];
            $diffMin = $period2Stats['min'] - $period1Stats['min'];
            $diffMax = $period2Stats['max'] - $period1Stats['max'];

            $percentageChange = $period1Stats['avg'] > 0
                ? (($period2Stats['avg'] - $period1Stats['avg']) / $period1Stats['avg']) * 100
                : 0;

            $comparison[$param] = [
                'period1' => [
                    'avg' => $period1Stats['avg'],
                    'min' => $period1Stats['min'],
                    'max' => $period1Stats['max'],
                    'count' => count($period1Values),
                ],
                'period2' => [
                    'avg' => $period2Stats['avg'],
                    'min' => $period2Stats['min'],
                    'max' => $period2Stats['max'],
                    'count' => count($period2Values),
                ],
                'difference' => [
                    'avg' => round($diffAvg, 2),
                    'min' => round($diffMin, 2),
                    'max' => round($diffMax, 2),
                    'percentage' => round($percentageChange, 2).'%',
                ],
            ];
        }

        return $comparison;
    }

    private function calculateBasicStats(array $values): array
    {
        if (empty($values)) {
            return ['avg' => 0, 'min' => 0, 'max' => 0];
        }

        return [
            'avg' => round(array_sum($values) / count($values), 2),
            'min' => round(min($values), 2),
            'max' => round(max($values), 2),
        ];
    }

    private function fetchStatistics(
        string $stackId,
        array $parameters,
        string $from,
        string $to
    ): array {
        $statistics = [];

        foreach ($parameters as $param) {
            $data = DB::connection('pgsql_qdb')
                ->table('data_realtime')
                ->where('stack_id', $stackId)
                ->where('parameter_code', $param)
                ->whereBetween('waktu', [$from, $to])
                ->get();

            if ($data->isEmpty()) {
                $statistics[$param] = [
                    'count' => 0,
                    'avg' => null,
                    'min' => null,
                    'max' => null,
                    'stddev' => null,
                    'percentile' => null,
                ];

                continue;
            }

            $values = $data->pluck('value_final')->toArray();
            sort($values);

            $count = count($values);
            $avg = array_sum($values) / $count;
            $min = min($values);
            $max = max($values);

            $variance = 0;
            foreach ($values as $val) {
                $variance += pow($val - $avg, 2);
            }
            $stddev = $count > 0 ? sqrt($variance / $count) : 0;

            $percentiles = [
                'p25' => $values[(int) ($count * 0.25)] ?? null,
                'p50' => $values[(int) ($count * 0.50)] ?? null,
                'p75' => $values[(int) ($count * 0.75)] ?? null,
                'p90' => $values[(int) ($count * 0.90)] ?? null,
                'p95' => $values[(int) ($count * 0.95)] ?? null,
            ];

            $statistics[$param] = [
                'count' => $count,
                'avg' => round($avg, 2),
                'min' => round($min, 2),
                'max' => round($max, 2),
                'stddev' => round($stddev, 2),
                'percentile' => array_map(fn ($val) => $val !== null ? round($val, 2) : null, $percentiles),
            ];
        }

        return $statistics;
    }
}
