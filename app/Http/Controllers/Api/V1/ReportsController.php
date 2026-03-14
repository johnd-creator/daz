<?php

namespace App\Http\Controllers\Api\V1;

use App\Exports\ReportDataExport;
use App\Http\Controllers\Controller;
use App\Models\Cerobong;
use App\Models\Parameter;
use App\Models\SensorData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportsController extends Controller
{
    /**
     * Generate daily report.
     */
    public function daily(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => 'required|date_format:Y-m-d',
            'stack_id' => 'nullable|integer|exists:cerobongs,stack_id',
        ]);

        $date = $validated['date'];
        $stackId = $validated['stack_id'] ?? null;

        // Get cerobongs to report on
        $cerobongsQuery = Cerobong::where('status', 'active');
        if ($stackId) {
            $cerobongsQuery->where('stack_id', $stackId);
        }
        $cerobongs = $cerobongsQuery->get();

        // Get all active parameters
        $parameters = Parameter::active()->get();

        $reportData = [];
        $violations = [];
        $totalReadings = 0;
        $compliantReadings = 0;

        foreach ($cerobongs as $cerobong) {
            $cerobongData = [
                'cerobong' => [
                    'id' => $cerobong->id,
                    'code' => $cerobong->code,
                    'name' => $cerobong->name,
                    'stack_id' => $cerobong->stack_id,
                ],
                'parameters' => [],
            ];

            foreach ($parameters as $parameter) {
                // Get sensor data for the day
                $sensorData = SensorData::where('stack_id', $cerobong->stack_id)
                    ->where('parameter_code', $parameter->code)
                    ->whereDate('waktu', $date)
                    ->get();

                if ($sensorData->isEmpty()) {
                    continue;
                }

                $values = $sensorData->pluck('avg_value')
                    ->filter(fn ($value): bool => $value !== null)
                    ->map(fn ($value): float => (float) $value)
                    ->values();

                $totalReadings += $values->count();

                $avgValue = $values->avg();
                $minValue = $values->min();
                $maxValue = $values->max();

                // Get threshold
                $threshold = $parameter->threshold_levels;
                $criticalThreshold = $threshold['critical'] ?? null;

                // Check violations
                $hasViolation = false;
                if ($criticalThreshold && $maxValue > $criticalThreshold) {
                    $hasViolation = true;
                    $firstViolation = $sensorData
                        ->filter(fn (SensorData $row): bool => (float) $row->max_value > $criticalThreshold)
                        ->sortBy('waktu')
                        ->first();

                    $violations[] = [
                        'timestamp' => $firstViolation?->waktu,
                        'cerobong' => $cerobong->name,
                        'parameter' => $parameter->name,
                        'value' => $maxValue,
                        'threshold' => $criticalThreshold,
                        'deviation' => $maxValue - $criticalThreshold,
                    ];
                } else {
                    $compliantReadings += $values->count();
                }

                $cerobongData['parameters'][] = [
                    'parameter_code' => $parameter->code,
                    'parameter_name' => $parameter->name,
                    'unit' => $parameter->unit,
                    'average' => round($avgValue, 2),
                    'min' => round($minValue, 2),
                    'max' => round($maxValue, 2),
                    'count' => $values->count(),
                    'threshold' => $threshold,
                    'has_violation' => $hasViolation,
                    'compliance_status' => $hasViolation ? 'violation' : 'compliant',
                ];
            }

            $reportData[] = $cerobongData;
        }

        // Calculate summary
        $compliancePercentage = $totalReadings > 0 ? round(($compliantReadings / $totalReadings) * 100, 2) : 100;

        return response()->json([
            'summary' => [
                'date' => $date,
                'total_readings' => $totalReadings,
                'compliant_readings' => $compliantReadings,
                'violation_count' => count($violations),
                'compliance_percentage' => $compliancePercentage,
                'cerobongs_count' => $cerobongs->count(),
            ],
            'data' => $reportData,
            'violations' => $violations,
        ]);
    }

    /**
     * Generate monthly report.
     */
    public function monthly(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'month' => 'required|integer|min:1|max:12',
            'year' => 'required|integer|min:2020|max:2099',
            'stack_id' => 'nullable|integer|exists:cerobongs,stack_id',
        ]);

        $month = $validated['month'];
        $year = $validated['year'];
        $stackId = $validated['stack_id'] ?? null;

        // Get cerobongs to report on
        $cerobongsQuery = Cerobong::where('status', 'active');
        if ($stackId) {
            $cerobongsQuery->where('stack_id', $stackId);
        }
        $cerobongs = $cerobongsQuery->get();

        // Get all active parameters
        $parameters = Parameter::active()->get();

        $reportData = [];
        $monthlyStats = [];
        $dailyAverages = [];

        // Get daily averages for each parameter
        foreach ($cerobongs as $cerobong) {
            foreach ($parameters as $parameter) {
                // Query sensor data for the month
                $sensorData = SensorData::query()
                    ->select(
                        DB::raw('DATE(waktu) as date'),
                        DB::raw('AVG(avg_value) as avg_value'),
                        DB::raw('MAX(max_value) as max_value'),
                        DB::raw('MIN(min_value) as min_value'),
                        DB::raw('SUM(count) as count')
                    )
                    ->where('stack_id', $cerobong->stack_id)
                    ->where('parameter_code', $parameter->code)
                    ->whereYear('waktu', $year)
                    ->whereMonth('waktu', $month)
                    ->groupBy(DB::raw('DATE(waktu)'))
                    ->orderBy('date')
                    ->get();

                if ($sensorData->isEmpty()) {
                    continue;
                }

                // Calculate monthly statistics
                $monthlyAvg = $sensorData->avg('avg_value');
                $monthlyMax = $sensorData->max('max_value');
                $monthlyMin = $sensorData->min('min_value');

                // Get threshold
                $threshold = $parameter->threshold_levels;
                $criticalThreshold = $threshold['critical'] ?? null;

                // Count violations
                $violationCount = 0;
                foreach ($sensorData as $day) {
                    if ($criticalThreshold && $day->max_value > $criticalThreshold) {
                        $violationCount++;
                    }

                    // Store daily averages for trending
                    $dailyAverages[] = [
                        'date' => $day->date,
                        'cerobong' => $cerobong->name,
                        'parameter' => $parameter->name,
                        'average' => round($day->avg_value, 2),
                        'max' => round($day->max_value, 2),
                        'min' => round($day->min_value, 2),
                    ];
                }

                $monthlyStats[] = [
                    'cerobong' => $cerobong->name,
                    'parameter' => $parameter->name,
                    'parameter_code' => $parameter->code,
                    'unit' => $parameter->unit,
                    'monthly_average' => round($monthlyAvg, 2),
                    'monthly_max' => round($monthlyMax, 2),
                    'monthly_min' => round($monthlyMin, 2),
                    'threshold' => $threshold,
                    'violation_days' => $violationCount,
                    'compliance_percentage' => $sensorData->count() > 0
                        ? round((($sensorData->count() - $violationCount) / $sensorData->count()) * 100, 2)
                        : 100,
                ];
            }
        }

        // Calculate overall summary
        $totalViolationDays = collect($monthlyStats)->sum('violation_days');

        return response()->json([
            'summary' => [
                'month' => $month,
                'year' => $year,
                'total_parameters' => count($monthlyStats),
                'total_violation_days' => $totalViolationDays,
            ],
            'monthly_stats' => $monthlyStats,
            'daily_trends' => $dailyAverages,
        ]);
    }

    /**
     * Get violation report.
     */
    public function violations(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => 'required|date_format:Y-m-d',
            'end_date' => 'required|date_format:Y-m-d|after_or_equal:start_date',
            'stack_id' => 'nullable|integer|exists:cerobongs,stack_id',
            'parameter_code' => 'nullable|string|exists:parameters,code',
        ]);

        $startDate = $validated['start_date'];
        $endDate = $validated['end_date'];
        $stackId = $validated['stack_id'] ?? null;
        $parameterCode = $validated['parameter_code'] ?? null;

        // Get parameters to check
        $parametersQuery = Parameter::active();
        if ($parameterCode) {
            $parametersQuery->where('code', $parameterCode);
        }
        $parameters = $parametersQuery->get();

        $violations = [];

        foreach ($parameters as $parameter) {
            // Get threshold
            $threshold = $parameter->threshold_levels;
            $criticalThreshold = $threshold['critical'] ?? null;

            if (! $criticalThreshold) {
                continue;
            }

            // Query violations from sensor data
            $query = SensorData::where('parameter_code', $parameter->code)
                ->whereBetween('waktu', [$startDate, $endDate])
                ->where('max_value', '>', $criticalThreshold);

            if ($stackId) {
                $query->where('stack_id', $stackId);
            }

            $violationData = $query->get();

            foreach ($violationData as $violation) {
                $cerobong = Cerobong::where('stack_id', $violation->stack_id)->first();

                $violations[] = [
                    'timestamp' => $violation->waktu->format('Y-m-d H:i:s'),
                    'cerobong' => [
                        'id' => $cerobong?->id,
                        'code' => $cerobong?->code,
                        'name' => $cerobong?->name,
                        'stack_id' => $violation->stack_id,
                    ],
                    'parameter' => [
                        'code' => $parameter->code,
                        'name' => $parameter->name,
                        'unit' => $parameter->unit,
                    ],
                    'value' => $violation->max_value,
                    'threshold' => $criticalThreshold,
                    'deviation' => round($violation->max_value - $criticalThreshold, 2),
                    'severity' => $violation->max_value > ($criticalThreshold * 1.5) ? 'critical' : 'warning',
                ];
            }
        }

        // Sort by timestamp descending
        usort($violations, fn ($a, $b) => strcmp($b['timestamp'], $a['timestamp']));

        return response()->json([
            'summary' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'total_violations' => count($violations),
                'filter_stack_id' => $stackId,
                'filter_parameter_code' => $parameterCode,
            ],
            'violations' => $violations,
        ]);
    }

    /**
     * Export data to CSV.
     */
    public function exportCsv(Request $request): BinaryFileResponse|JsonResponse
    {
        $validated = $request->validate([
            'start_date' => 'required|date_format:Y-m-d',
            'end_date' => 'required|date_format:Y-m-d|after_or_equal:start_date',
            'stack_id' => 'nullable|integer|exists:cerobongs,stack_id',
            'parameter_code' => 'nullable|string|exists:parameters,code',
            'aggregation' => 'nullable|in:raw,5min,hourly,daily',
        ]);

        $filename = 'report_'.$validated['start_date'].'_to_'.$validated['end_date'].'.csv';

        try {
            return Excel::download(
                new ReportDataExport($validated),
                $filename,
                \Maatwebsite\Excel\Excel::CSV
            );
        } catch (\Exception $e) {
            Log::error('CSV export failed', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to export data',
            ], 500);
        }
    }

    /**
     * Export data to Excel.
     */
    public function exportExcel(Request $request): BinaryFileResponse|JsonResponse
    {
        $validated = $request->validate([
            'start_date' => 'required|date_format:Y-m-d',
            'end_date' => 'required|date_format:Y-m-d|after_or_equal:start_date',
            'stack_id' => 'nullable|integer|exists:cerobongs,stack_id',
            'parameter_code' => 'nullable|string|exists:parameters,code',
            'aggregation' => 'nullable|in:raw,5min,hourly,daily',
        ]);

        $filename = 'report_'.$validated['start_date'].'_to_'.$validated['end_date'].'.xlsx';

        try {
            return Excel::download(
                new ReportDataExport($validated),
                $filename,
                \Maatwebsite\Excel\Excel::XLSX
            );
        } catch (\Exception $e) {
            Log::error('Excel export failed', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to export data',
            ], 500);
        }
    }
}
