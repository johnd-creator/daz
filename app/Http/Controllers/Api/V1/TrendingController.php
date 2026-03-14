<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\TrendingCompareRequest;
use App\Http\Requests\Api\V1\TrendingDataRequest;
use App\Http\Requests\Api\V1\TrendingStatisticsRequest;
use App\Http\Resources\TrendingCompareResource;
use App\Http\Resources\TrendingDataResource;
use App\Http\Resources\TrendingOptionsResource;
use App\Http\Resources\TrendingStatisticsResource;
use App\Services\TrendingService;
use Illuminate\Http\JsonResponse;

class TrendingController extends Controller
{
    public function __construct(private TrendingService $trendingService) {}

    public function options(): JsonResponse
    {
        return (new TrendingOptionsResource([
            'data' => $this->trendingService->getOptions(),
        ]))->response();
    }

    public function index(TrendingDataRequest $request): JsonResponse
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

        return (new TrendingDataResource([
            'data' => $result['series'],
            'meta' => [
                'stack_id' => $request->stack_id,
                'parameters' => $request->getParameters(),
                'from' => $request->from,
                'to' => $request->to,
                'resolution' => $request->getResolution(),
                'total_points' => $result['total_points'],
                'data_mode' => 'adjusted',
                'data_source' => $result['data_source'],
                'execution_time_ms' => round($executionTime, 2),
            ],
        ]))->response();
    }

    public function compare(TrendingCompareRequest $request): JsonResponse
    {
        $startTime = microtime(true);

        $comparison = $this->trendingService->compare(
            $request->stack_id,
            $request->getParameters(),
            $request->period1_start,
            $request->period1_end,
            $request->period2_start,
            $request->period2_end,
            $request->getResolution()
        );

        $executionTime = (microtime(true) - $startTime) * 1000;

        return (new TrendingCompareResource([
            'data' => $comparison['data'],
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
                'data_mode' => 'adjusted',
                'data_source' => $comparison['data_source'],
                'execution_time_ms' => round($executionTime, 2),
            ],
        ]))->response();
    }

    public function statistics(TrendingStatisticsRequest $request): JsonResponse
    {
        $startTime = microtime(true);

        $statistics = $this->trendingService->getStatistics(
            $request->stack_id,
            $request->getParameters(),
            $request->from,
            $request->to,
            $request->getResolution()
        );

        $executionTime = (microtime(true) - $startTime) * 1000;

        return (new TrendingStatisticsResource([
            'data' => $statistics['data'],
            'meta' => [
                'stack_id' => $request->stack_id,
                'parameters' => $request->getParameters(),
                'from' => $request->from,
                'to' => $request->to,
                'resolution' => $request->getResolution(),
                'data_mode' => 'adjusted',
                'data_source' => $statistics['data_source'],
                'execution_time_ms' => round($executionTime, 2),
            ],
        ]))->response();
    }
}
