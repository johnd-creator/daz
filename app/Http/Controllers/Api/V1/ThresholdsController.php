<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdateThresholdRequest;
use App\Models\Parameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ThresholdsController extends Controller
{
    /**
     * Get all thresholds.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Parameter::query();

        // Filter by cerobong if provided
        if ($request->has('cerobong_id')) {
            $query->where('cerobong_id', $request->cerobong_id);
        }

        // Filter by status if provided (default to active)
        $status = $request->input('status', 'active');
        $query->where('status', $status);

        $parameters = $query->orderBy('code')->get();

        $thresholds = $parameters->map(fn (Parameter $parameter) => $this->transformParameterThreshold($parameter));

        return response()->json([
            'data' => $thresholds,
        ]);
    }

    /**
     * Get threshold by parameter code.
     */
    public function show(Request $request, string $parameterCode): JsonResponse
    {
        $parameter = Parameter::where('code', $parameterCode)->firstOrFail();

        return response()->json([
            'data' => $this->transformParameterThreshold($parameter),
        ]);
    }

    /**
     * Update threshold for a parameter.
     */
    public function update(UpdateThresholdRequest $request, string $parameterCode): JsonResponse
    {
        $parameter = Parameter::where('code', $parameterCode)->firstOrFail();
        $validated = $request->validated();
        $existingThresholds = $parameter->threshold_levels;
        $warningThreshold = array_key_exists('warning', $validated) ? $validated['warning'] : $existingThresholds['warning'];
        $criticalThreshold = array_key_exists('critical', $validated) ? $validated['critical'] : $existingThresholds['critical'];
        $maintenanceThreshold = array_key_exists('maintenance', $validated) ? $validated['maintenance'] : $existingThresholds['maintenance'];

        $parameter->update([
            'warning_threshold' => $warningThreshold,
            'critical_threshold' => $criticalThreshold,
            'maintenance_threshold' => $maintenanceThreshold,
            'threshold' => $criticalThreshold,
        ]);

        Log::info('Parameter threshold updated', [
            'parameter_id' => $parameter->id,
            'parameter_code' => $parameter->code,
            'thresholds' => $parameter->threshold_levels,
            'user_id' => auth()->id(),
        ]);

        return response()->json([
            'message' => 'Threshold updated successfully',
            'data' => $this->transformParameterThreshold($parameter->refresh()),
        ]);
    }

    /**
     * Batch update thresholds for multiple parameters.
     */
    public function batchUpdate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'thresholds' => 'required|array|min:1',
            'thresholds.*.parameter_code' => 'required|string|exists:parameters,code',
            'thresholds.*.warning' => 'nullable|numeric|min:0',
            'thresholds.*.critical' => 'nullable|numeric|min:0',
            'thresholds.*.maintenance' => 'nullable|numeric|min:0',
        ]);

        $updatedCount = 0;
        $errors = [];

        foreach ($validated['thresholds'] as $thresholdData) {
            try {
                $parameter = Parameter::where('code', $thresholdData['parameter_code'])->first();

                if (! $parameter) {
                    $errors[] = [
                        'parameter_code' => $thresholdData['parameter_code'],
                        'error' => 'Parameter not found',
                    ];

                    continue;
                }

                $existingThresholds = $parameter->threshold_levels;

                $parameter->update([
                    'warning_threshold' => array_key_exists('warning', $thresholdData) ? $thresholdData['warning'] : $existingThresholds['warning'],
                    'critical_threshold' => array_key_exists('critical', $thresholdData) ? $thresholdData['critical'] : $existingThresholds['critical'],
                    'maintenance_threshold' => array_key_exists('maintenance', $thresholdData) ? $thresholdData['maintenance'] : $existingThresholds['maintenance'],
                    'threshold' => array_key_exists('critical', $thresholdData) ? $thresholdData['critical'] : $existingThresholds['critical'],
                ]);

                $updatedCount++;
            } catch (\Exception $e) {
                $errors[] = [
                    'parameter_code' => $thresholdData['parameter_code'],
                    'error' => $e->getMessage(),
                ];
            }
        }

        Log::info('Batch threshold update', [
            'updated_count' => $updatedCount,
            'error_count' => count($errors),
            'user_id' => auth()->id(),
        ]);

        return response()->json([
            'message' => "Updated {$updatedCount} threshold(s)",
            'updated_count' => $updatedCount,
            'errors' => $errors,
        ]);
    }

    private function transformParameterThreshold(Parameter $parameter): array
    {
        return [
            'id' => $parameter->id,
            'parameter_code' => $parameter->code,
            'parameter_name' => $parameter->name,
            'unit' => $parameter->unit,
            'thresholds' => $parameter->threshold_levels,
        ];
    }
}
