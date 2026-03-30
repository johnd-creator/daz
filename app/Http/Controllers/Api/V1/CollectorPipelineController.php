<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\TransformCollectorBatchRequest;
use App\Models\Cerobong;
use App\Services\LegacyNormalizationService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CollectorPipelineController extends Controller
{
    public function __construct(private LegacyNormalizationService $legacyNormalizationService) {}

    public function transformBatch(TransformCollectorBatchRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $cerobong = Cerobong::query()
            ->with([
                'parameters' => function ($query): void {
                    $query->active()->orderBy('code');
                },
            ])
            ->where('stack_id', $validated['stack_id'])
            ->firstOrFail();

        $timestamp = isset($validated['waktu'])
            ? CarbonImmutable::parse($validated['waktu'])
            : CarbonImmutable::now();

        $transformed = $this->legacyNormalizationService->transformBatch(
            $cerobong,
            $cerobong->parameters,
            $validated['readings'],
            $timestamp
        );

        if (array_key_exists('CO', $validated['readings'])) {
            $coTransformed = $transformed['CO'] ?? null;

            Log::info('Collector CO transformation', [
                'stack_id' => $cerobong->stack_id,
                'waktu' => $timestamp->toIso8601String(),
                'raw_value' => $validated['readings']['CO'],
                'value' => $coTransformed['value'] ?? null,
                'value_normalisasi' => $coTransformed['value_normalisasi'] ?? null,
                'value_final' => $coTransformed['value_final'] ?? null,
                'transformation_status' => $coTransformed['transformation_status'] ?? null,
            ]);
        }

        $statuses = collect($transformed)->pluck('transformation_status')->unique()->values();
        $transformationStatus = $statuses->contains('failed')
            ? ($statuses->count() > 1 ? 'partial' : 'failed')
            : 'ok';

        Cache::put(
            "collector:pipeline:{$cerobong->stack_id}",
            [
                'transformation_status' => $transformationStatus,
                'waktu' => $timestamp->toIso8601String(),
            ],
            now()->addMinutes(30)
        );

        return response()->json([
            'success' => true,
            'data' => $transformed,
            'meta' => [
                'stack_id' => $cerobong->stack_id,
                'waktu' => $timestamp->toIso8601String(),
                'transformation_status' => $transformationStatus,
            ],
        ]);
    }

    public function status(string $stackId): JsonResponse
    {
        $cerobong = Cerobong::query()
            ->where('stack_id', $stackId)
            ->firstOrFail();

        $recentWindow = now()->subSeconds(30);
        $status = Cache::get("collector:pipeline:{$stackId}", [
            'transformation_status' => 'unknown',
            'waktu' => null,
        ]);

        $recentRows = DB::connection('pgsql_qdb')
            ->table('data_realtime')
            ->where('stack_id', $stackId)
            ->where('waktu', '>=', $recentWindow)
            ->selectRaw("
                COUNT(*) as total_rows,
                SUM(CASE WHEN transformation_status = 'ok' THEN 1 ELSE 0 END) as ok_rows,
                SUM(CASE WHEN transformation_status = 'failed' THEN 1 ELSE 0 END) as failed_rows,
                MAX(waktu) as latest_row_at
            ")
            ->first();

        return response()->json([
            'success' => true,
            'data' => [
                'stack_id' => $cerobong->stack_id,
                'cerobong_code' => $cerobong->code,
                'transformation_status' => $status['transformation_status'] ?? 'unknown',
                'last_pipeline_at' => $status['waktu'] ?? null,
                'recent_rows' => [
                    'total' => (int) ($recentRows->total_rows ?? 0),
                    'ok' => (int) ($recentRows->ok_rows ?? 0),
                    'failed' => (int) ($recentRows->failed_rows ?? 0),
                    'latest_row_at' => $recentRows->latest_row_at,
                ],
            ],
        ]);
    }
}
