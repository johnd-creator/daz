<?php

namespace App\Services;

use App\Models\Cerobong;
use App\Models\Parameter;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class LegacyNormalizationService
{
    private const GAS_CONVERSION_FACTOR = 30.01 / (0.08206 * (25 + 273.15));

    /**
     * @param  Collection<int, Parameter>  $parameters
     * @param  array<string, float|int|string|null>  $rawReadings
     * @return array<string, array{
     *     value: float|null,
     *     value_normalisasi: float|null,
     *     value_correction: float|null,
     *     value_final: float|null,
     *     transformation_status: 'ok'|'failed'
     * }>
     */
    public function transformBatch(
        Cerobong $cerobong,
        Collection $parameters,
        array $rawReadings,
        CarbonInterface $timestamp
    ): array {
        $parameterMap = $parameters->keyBy(fn (Parameter $parameter): string => strtoupper($parameter->code));
        $normalizedValues = [];
        $failedParameters = [];

        foreach ($rawReadings as $parameterCode => $rawValue) {
            $parameter = $parameterMap->get(strtoupper($parameterCode));

            try {
                if ($rawValue === null || $rawValue === '') {
                    throw new \RuntimeException('Missing raw reading value.');
                }

                $normalizedValues[$parameterCode] = $this->normalizeValue(
                    $parameterCode,
                    $this->toFloat($rawValue),
                    $parameter,
                    $cerobong,
                    $rawReadings
                );
            } catch (\Throwable) {
                $normalizedValues[$parameterCode] = null;
                $failedParameters[$parameterCode] = true;
            }
        }

        $transformed = [];
        $normalizedOxygen = $this->resolveNormalizedOxygen($normalizedValues, $rawReadings);

        foreach ($rawReadings as $parameterCode => $rawValue) {
            $parameter = $parameterMap->get(strtoupper($parameterCode));
            $raw = $this->nullableToFloat($rawValue);
            $normalized = $normalizedValues[$parameterCode] ?? null;

            if (($failedParameters[$parameterCode] ?? false) || $normalized === null || $this->isOperationallyInvalidReading($parameterCode, $raw, $normalized)) {
                $transformed[$parameterCode] = [
                    'value' => $raw,
                    'value_normalisasi' => null,
                    'value_correction' => null,
                    'value_final' => null,
                    'transformation_status' => 'failed',
                    'waktu' => $timestamp->format('Y-m-d H:i:s'),
                ];

                continue;
            }

            $adjusted = $normalized;
            $hasAdjustment = false;

            try {
                if ($parameter) {
                    $hasAdjustment = $this->parameterHasAdjustment($parameter);
                    $adjusted = $this->applyAdjustment($normalized, $parameter, $normalizedOxygen);
                }
            } catch (\Throwable) {
                $transformed[$parameterCode] = [
                    'value' => $raw,
                    'value_normalisasi' => $normalized,
                    'value_correction' => null,
                    'value_final' => null,
                    'transformation_status' => 'failed',
                    'waktu' => $timestamp->format('Y-m-d H:i:s'),
                ];

                continue;
            }

            $finalValue = $hasAdjustment ? $this->roundStageValue($parameterCode, $adjusted) : $normalized;

            $transformed[$parameterCode] = [
                'value' => $raw,
                'value_normalisasi' => $normalized,
                'value_correction' => $hasAdjustment ? $finalValue : null,
                'value_final' => $finalValue,
                'transformation_status' => 'ok',
                'waktu' => $timestamp->format('Y-m-d H:i:s'),
            ];
        }

        return $transformed;
    }

    /**
     * @param  array<string, float|int|string|null>  $rawReadings
     */
    public function normalizeValue(
        string $parameterCode,
        float $rawValue,
        ?Parameter $parameter,
        Cerobong $cerobong,
        array $rawReadings
    ): float {
        if (! $parameter || ! $parameter->legacy_normalization_enabled) {
            return $this->roundStageValue($parameterCode, $rawValue);
        }

        $currentValue = $rawValue;
        $rawOxygen = $this->resolveRawOxygen($rawReadings);

        if (! empty($parameter->legacy_normalize_formula)) {
            $currentValue = app(FormulaEvaluationService::class)->evaluate(
                (string) $parameter->legacy_normalize_formula,
                [
                    'value' => $currentValue,
                    'O2' => $rawOxygen,
                    'threshold' => (float) ($parameter->threshold_levels['critical'] ?? $parameter->threshold ?? 0),
                    'constant' => 0.0,
                ]
            );
        }

        if ($this->requiresLegacyGasConversion($parameterCode)) {
            $currentValue *= self::GAS_CONVERSION_FACTOR;
        }

        $currentValue = $this->applyLegacyThresholdClamp($parameterCode, $currentValue, $parameter);
        $currentValue = $this->applyLegacyStateOverrides($parameterCode, $currentValue, $parameter, $cerobong, $rawOxygen);

        return $this->roundStageValue($parameterCode, $currentValue);
    }

    public function parameterHasAdjustment(Parameter $parameter): bool
    {
        return ! empty($parameter->normalize)
            || ! empty($parameter->adjust)
            || ! is_null($parameter->constant)
            || ! empty($parameter->formula);
    }

    public function applyAdjustment(float $normalizedValue, Parameter $parameter, float $oxygenValue): float
    {
        if (! $this->parameterHasAdjustment($parameter)) {
            return $normalizedValue;
        }

        return app(FormulaEvaluationService::class)->applyFormulas(
            $normalizedValue,
            $parameter,
            [
                'O2' => $oxygenValue,
                'threshold' => (float) ($parameter->threshold_levels['critical'] ?? $parameter->threshold ?? 0),
                'constant' => (float) ($parameter->constant ?? 0),
            ]
        );
    }

    /**
     * @param  array<string, float|int|string|null>  $rawReadings
     * @param  array<string, float>  $normalizedValues
     */
    public function resolveNormalizedOxygen(array $normalizedValues, array $rawReadings): float
    {
        foreach (['O2', 'o2'] as $key) {
            if (array_key_exists($key, $normalizedValues) && $normalizedValues[$key] !== null) {
                return (float) $normalizedValues[$key];
            }
        }

        return $this->resolveRawOxygen($rawReadings);
    }

    /**
     * @param  array<string, float|int|string|null>  $rawReadings
     */
    public function resolveRawOxygen(array $rawReadings): float
    {
        foreach (['O2', 'o2'] as $key) {
            if (array_key_exists($key, $rawReadings) && $rawReadings[$key] !== null && $rawReadings[$key] !== '') {
                return $this->toFloat($rawReadings[$key]);
            }
        }

        return 0.0;
    }

    private function applyLegacyThresholdClamp(string $parameterCode, float $value, Parameter $parameter): float
    {
        $threshold = (float) ($parameter->threshold_levels['critical'] ?? $parameter->threshold ?? 0);

        if ($threshold <= 0) {
            return $value;
        }

        if (($value / $threshold) >= 2) {
            return $this->legacyMaintenanceValue($parameterCode);
        }

        return $value;
    }

    private function applyLegacyStateOverrides(
        string $parameterCode,
        float $value,
        Parameter $parameter,
        Cerobong $cerobong,
        float $rawOxygen
    ): float {
        if ($value === 0.0) {
            return 0.0;
        }

        if ($value < 0.0) {
            return $this->legacyMaintenanceValue($parameterCode);
        }

        if (
            $parameter->legacy_maintenance_enabled
            && $cerobong->is_under_maintenance
        ) {
            return $this->legacyMaintenanceValue($parameterCode);
        }

        if ($rawOxygen > 18.0) {
            return $this->legacyMaintenanceValue($parameterCode);
        }

        return $value;
    }

    private function isOperationallyInvalidReading(string $parameterCode, ?float $rawValue, ?float $normalizedValue): bool
    {
        if ($this->normalizeCode($parameterCode) !== 'CO') {
            return false;
        }

        if ($rawValue !== null && $rawValue <= 0.0) {
            return true;
        }

        return $normalizedValue !== null && $normalizedValue <= 0.0;
    }

    private function requiresLegacyGasConversion(string $parameterCode): bool
    {
        return ! in_array($this->normalizeCode($parameterCode), ['O2', 'LAJU_ALIR', 'PM'], true);
    }

    private function legacyMaintenanceValue(string $parameterCode): float
    {
        return $this->normalizeCode($parameterCode) === 'HG' ? 0.0001 : 1.0;
    }

    private function roundStageValue(string $parameterCode, float $value): float
    {
        return round($value, $this->normalizeCode($parameterCode) === 'HG' ? 5 : 3);
    }

    private function normalizeCode(string $parameterCode): string
    {
        return strtoupper(str_replace(' ', '_', $parameterCode));
    }

    private function toFloat(float|int|string $value): float
    {
        return (float) $value;
    }

    private function nullableToFloat(float|int|string|null $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (float) $value;
    }
}
