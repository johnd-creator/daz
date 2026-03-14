<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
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

        $thresholds = $parameters->map(function ($parameter) {
            $threshold = $parameter->threshold ? json_decode($parameter->threshold, true) : [];

            return [
                'id' => $parameter->id,
                'parameter_code' => $parameter->code,
                'parameter_name' => $parameter->name,
                'unit' => $parameter->unit,
                'thresholds' => [
                    'warning' => $threshold['warning'] ?? null,
                    'critical' => $threshold['critical'] ?? null,
                    'maintenance' => $threshold['maintenance'] ?? null,
                ],
            ];
        });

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

        $threshold = $parameter->threshold ? json_decode($parameter->threshold, true) : [];

        return response()->json([
            'data' => [
                'id' => $parameter->id,
                'parameter_code' => $parameter->code,
                'parameter_name' => $parameter->name,
                'unit' => $parameter->unit,
                'thresholds' => [
                    'warning' => $threshold['warning'] ?? null,
                    'critical' => $threshold['critical'] ?? null,
                    'maintenance' => $threshold['maintenance'] ?? null,
                ],
            ],
        ]);
    }

    /**
     * Update threshold for a parameter.
     */
    public function update(Request $request, string $parameterCode): JsonResponse
    {
        $parameter = Parameter::where('code', $parameterCode)->firstOrFail();

        $validated = $request->validate([
            'warning' => 'nullable|numeric|min:0',
            'critical' => 'nullable|numeric|min:0',
            'maintenance' => 'nullable|numeric|min:0',
        ]);

        // Get existing threshold
        $existingThreshold = $parameter->threshold ? json_decode($parameter->threshold, true) : [];

        // Merge with new values
        $newThreshold = array_merge($existingThreshold, array_filter($validated, fn ($value) => $value !== null));

        $parameter->update([
            'threshold' => json_encode($newThreshold),
        ]);

        Log::info('Parameter threshold updated', [
            'parameter_id' => $parameter->id,
            'parameter_code' => $parameter->code,
            'thresholds' => $newThreshold,
            'user_id' => auth()->id(),
        ]);

        return response()->json([
            'message' => 'Threshold updated successfully',
            'data' => [
                'id' => $parameter->id,
                'parameter_code' => $parameter->code,
                'thresholds' => $newThreshold,
            ],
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

                // Get existing threshold
                $existingThreshold = $parameter->threshold ? json_decode($parameter->threshold, true) : [];

                // Merge with new values
                $newThreshold = array_merge($existingThreshold, array_filter([
                    'warning' => $thresholdData['warning'] ?? null,
                    'critical' => $thresholdData['critical'] ?? null,
                    'maintenance' => $thresholdData['maintenance'] ?? null,
                ], fn ($value) => $value !== null));

                $parameter->update([
                    'threshold' => json_encode($newThreshold),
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
}
