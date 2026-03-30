<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ParameterRequest;
use App\Http\Requests\Api\V1\UpdateParameterFormulaRequest;
use App\Http\Resources\ParameterResource;
use App\Models\Parameter;
use App\Models\ParameterFormulaHistory;
use App\Services\FormulaEvaluationService;
use App\Services\FormulaValidationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ParameterController extends Controller
{
    /**
     * Display a listing of parameters.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Parameter::query()->with('cerobong');

        // Filter by cerobong if provided
        if ($request->has('cerobong_id')) {
            $query->where('cerobong_id', $request->cerobong_id);
        }

        // Filter by status if provided
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by stack_id if provided
        if ($request->filled('stack_id')) {
            $query->whereHas('cerobong', function ($builder) use ($request): void {
                $builder->where('stack_id', $request->string('stack_id')->toString());
            });
        }

        $parameters = $query->orderBy('cerobong_id')->orderBy('code')->get();

        return ParameterResource::collection($parameters);
    }

    /**
     * Store a newly created parameter.
     */
    public function store(ParameterRequest $request): ParameterResource
    {
        $parameter = Parameter::create($request->validated());

        return new ParameterResource($parameter->load('cerobong'));
    }

    /**
     * Display the specified parameter.
     */
    public function show(Parameter $parameter): ParameterResource
    {
        return new ParameterResource($parameter->load('cerobong'));
    }

    /**
     * Update the specified parameter.
     */
    public function update(ParameterRequest $request, Parameter $parameter): ParameterResource
    {
        $parameter->update($request->validated());

        return new ParameterResource($parameter->load('cerobong'));
    }

    public function updateFormula(UpdateParameterFormulaRequest $request, Parameter $parameter): JsonResponse
    {
        $parameter->update($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Formula parameter berhasil disimpan',
            'data' => new ParameterResource($parameter->load('cerobong')),
        ]);
    }

    /**
     * Remove the specified parameter.
     */
    public function destroy(Parameter $parameter): JsonResponse
    {
        $parameter->delete();

        return response()->json([
            'message' => 'Parameter deleted successfully',
        ]);
    }

    /**
     * Get parameters by cerobong.
     */
    public function byCerobong(int $cerobongId): AnonymousResourceCollection
    {
        $parameters = Parameter::where('cerobong_id', $cerobongId)
            ->with('cerobong')
            ->get();

        return ParameterResource::collection($parameters);
    }

    /**
     * Get active parameters by cerobong.
     */
    public function getActiveByCerobong(int $cerobongId): AnonymousResourceCollection
    {
        $parameters = Parameter::where('cerobong_id', $cerobongId)
            ->where('status', 'active')
            ->with('cerobong')
            ->get();

        return ParameterResource::collection($parameters);
    }

    /**
     * Test formula for a parameter.
     */
    public function testFormula(Request $request, Parameter $parameter): JsonResponse
    {
        $request->validate([
            'value' => 'required|numeric',
            'context' => 'sometimes|array',
        ]);

        $value = (float) $request->input('value');
        $context = $request->input('context', []);

        try {
            $service = new FormulaEvaluationService;
            $result = $service->applyFormulas(
                $value,
                $parameter,
                $context
            );

            return response()->json([
                'success' => true,
                'original' => $value,
                'result' => $result,
                'parameter' => new ParameterResource($parameter),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Bulk update status for multiple parameters.
     */
    public function bulkUpdateStatus(Request $request): JsonResponse
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer|exists:parameters,id',
            'status' => 'required|in:active,inactive,maintenance',
        ]);

        $updated = Parameter::whereIn('id', $request->ids)
            ->update(['status' => $request->status]);

        return response()->json([
            'message' => "Updated {$updated} parameter(s)",
            'updated_count' => $updated,
        ]);
    }

    /**
     * Duplicate a parameter.
     */
    public function duplicate(Request $request, Parameter $parameter): ParameterResource
    {
        $request->validate([
            'code' => 'required|string|unique:parameters,code',
            'name' => 'required|string',
        ]);

        $newParameter = $parameter->replicate([
            'code',
            'name',
            'created_at',
            'updated_at',
        ]);

        $newParameter->code = $request->code;
        $newParameter->name = $request->name;
        $newParameter->save();

        return new ParameterResource($newParameter->load('cerobong'));
    }

    /**
     * Validate formula syntax.
     *
     * KONSEP: Validate formula syntax sebelum disimpan.
     * Use case: Real-time validation di form editor.
     */
    public function validateFormula(Request $request): JsonResponse
    {
        $request->validate([
            'formula' => 'required|string',
            'formula_type' => 'sometimes|in:normalize,adjust,correction,formula',
        ]);

        $formula = $request->input('formula');
        $formulaType = $request->input('formula_type', 'formula');

        try {
            $validator = new FormulaValidationService;
            $result = $validator->validate($formula, $formulaType);

            return response()->json([
                'success' => $result['valid'],
                'valid' => $result['valid'],
                'errors' => $result['errors'],
                'warnings' => $result['warnings'],
                'normalized_formula' => $result['normalized_formula'],
            ]);
        } catch (\Exception $e) {
            Log::error('Formula validation error', [
                'formula' => $formula,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'valid' => false,
                'errors' => [$e->getMessage()],
                'warnings' => [],
            ], 422);
        }
    }

    /**
     * Preview formula impact on historical data.
     *
     * KONSEP: Test formula dengan sample data dari sensor_data.
     * Use case: User bisa preview impact sebelum apply formula.
     */
    public function previewFormula(Request $request, Parameter $parameter): JsonResponse
    {
        $request->validate([
            'sample_size' => 'sometimes|integer|min:1|max:1000',
        ]);

        $sampleSize = $request->input('sample_size', 100);

        try {
            // Get sample historical data
            $sampleData = DB::connection('pgsql_qdb')
                ->table('data_realtime')
                ->select('value_normalisasi', 'value_final', 'waktu')
                ->where('parameter_code', $parameter->code)
                ->where('transformation_status', 'ok')
                ->where(function ($query): void {
                    $query
                        ->whereNotNull('value_normalisasi')
                        ->orWhereNotNull('value_final');
                })
                ->orderBy('waktu', 'desc')
                ->limit($sampleSize)
                ->get();

            if ($sampleData->isEmpty()) {
                return response()->json([
                    'success' => true,
                    'message' => 'No historical data available for preview',
                    'sample_count' => 0,
                    'samples' => [],
                ]);
            }

            $formulaService = new FormulaEvaluationService;
            $results = [];

            foreach ($sampleData as $data) {
                $rawValue = $data->value_normalisasi ?? $data->value_final;
                $context = ['O2' => $data->O2 ?? 7];

                try {
                    $processedValue = $formulaService->applyFormulas(
                        $rawValue,
                        $parameter,
                        $context
                    );

                    $results[] = [
                        'timestamp' => $data->waktu,
                        'raw_value' => $rawValue,
                        'processed_value' => $processedValue,
                        'difference' => $processedValue - $rawValue,
                        'context' => $context,
                    ];
                } catch (\Exception $e) {
                    // Skip invalid data points
                    continue;
                }
            }

            // Calculate statistics
            $differences = array_column($results, 'difference');
            $stats = [
                'sample_count' => count($results),
                'avg_difference' => count($differences) > 0 ? array_sum($differences) / count($differences) : 0,
                'min_difference' => count($differences) > 0 ? min($differences) : 0,
                'max_difference' => count($differences) > 0 ? max($differences) : 0,
            ];

            return response()->json([
                'success' => true,
                'stats' => $stats,
                'samples' => array_slice($results, 0, 50), // Max 50 samples untuk response
            ]);
        } catch (\Exception $e) {
            Log::error('Formula preview error', [
                'parameter_id' => $parameter->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get formula change history.
     *
     * KONSEP: Retrieve audit trail untuk perubahan formula.
     * Use case: User bisa melihat history dan melakukan rollback.
     */
    public function formulaHistory(Request $request, Parameter $parameter): JsonResponse
    {
        $request->validate([
            'limit' => 'sometimes|integer|min:1|max:100',
        ]);

        $limit = $request->input('limit', 50);

        $history = $parameter->formulaHistory()
            ->with('user:id,name,email')
            ->latest()
            ->limit($limit)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $history->map(function ($item) {
                return [
                    'id' => $item->id,
                    'snapshot' => $item->snapshot,
                    'change_reason' => $item->change_reason,
                    'created_at' => $item->created_at,
                    'user' => $item->user ? [
                        'id' => $item->user->id,
                        'name' => $item->user->name,
                        'email' => $item->user->email,
                    ] : null,
                    'ip_address' => $item->ip_address,
                ];
            }),
        ]);
    }

    /**
     * Rollback to previous formula version.
     *
     * KONSEP: Restore formula dari history.
     * Use case: User bisa rollback jika ada kesalahan.
     */
    public function rollbackFormula(Request $request, Parameter $parameter): JsonResponse
    {
        $request->validate([
            'history_id' => 'required|integer|exists:parameter_formula_history,id',
            'change_reason' => 'sometimes|string|max:500',
        ]);

        $historyId = $request->input('history_id');
        $changeReason = $request->input('change_reason', 'Rollback to previous version');

        try {
            $history = ParameterFormulaHistory::where('id', $historyId)
                ->where('parameter_id', $parameter->id)
                ->firstOrFail();

            // Simpan current state ke history sebelum rollback
            ParameterFormulaHistory::create([
                'parameter_id' => $parameter->id,
                'user_id' => auth()->id(),
                'normalize' => $parameter->normalize,
                'adjust' => $parameter->adjust,
                'constant' => $parameter->constant,
                'correction' => $parameter->correction,
                'formula' => $parameter->formula,
                'change_reason' => "Before rollback: {$changeReason}",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            // Restore formula dari history
            $parameter->update([
                'normalize' => $history->normalize,
                'adjust' => $history->adjust,
                'constant' => $history->constant,
                'correction' => $history->correction,
                'formula' => $history->formula,
            ]);

            Log::info('Parameter formula rolled back', [
                'parameter_id' => $parameter->id,
                'history_id' => $historyId,
                'user_id' => auth()->id(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Formula rolled back successfully',
                'data' => new ParameterResource($parameter->load('cerobong')),
            ]);
        } catch (\Exception $e) {
            Log::error('Formula rollback error', [
                'parameter_id' => $parameter->id,
                'history_id' => $historyId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
