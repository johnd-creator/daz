<?php

namespace App\Console\Commands;

use App\Models\Parameter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImportLegacyNormalizationCommand extends Command
{
    protected $signature = 'daz:import-legacy-normalization {--sql-dump= : Path to legacy DAS SQL dump}';

    protected $description = 'Import legacy normalize formulas and maintenance flags from DAS SQL dump';

    public function handle(): int
    {
        $path = $this->option('sql-dump') ?: base_path('../das/cems.sql');

        if (! is_file($path)) {
            $this->error("SQL dump not found: {$path}");

            return self::FAILURE;
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            $this->error("Unable to read SQL dump: {$path}");

            return self::FAILURE;
        }

        $rows = $this->extractLegacyParameterRows($contents);

        if ($rows === []) {
            $this->error('No legacy parameter rows found in SQL dump');

            return self::FAILURE;
        }

        $updated = 0;
        $skipped = 0;
        $ambiguous = 0;
        $unsafe = 0;

        DB::transaction(function () use ($rows, &$updated, &$skipped, &$ambiguous, &$unsafe): void {
            foreach ($rows as $row) {
                $code = $this->normalizeLegacyCode($row['parameter_code']);
                $conversion = $this->convertLegacyFormula($row['parameter_formula'], $code);
                $enableLegacyNormalization = Str::lower($row['parameter_status']) === 'active';
                $legacyMaintenanceEnabled = Str::lower($row['parameter_maintenance']) === 'active';

                $parameters = Parameter::query()
                    ->whereRaw('LOWER(code) = ?', [Str::lower($code)])
                    ->orWhereRaw('LOWER(parameter_code) = ?', [Str::lower($code)])
                    ->get();

                if ($parameters->isEmpty()) {
                    $skipped++;
                    $this->warn("No DAZ parameter matched legacy code {$code}");

                    continue;
                }

                if ($conversion['status'] === 'ambiguous') {
                    $ambiguous++;
                    $this->warn("Legacy formula for {$code} references unsupported parameter(s): {$conversion['message']}");
                }

                if ($conversion['status'] === 'unsafe') {
                    $unsafe++;
                    $this->error("Legacy formula for {$code} was not imported because it is unsafe: {$conversion['message']}");
                }

                foreach ($parameters as $parameter) {
                    $parameter->update([
                        'legacy_normalization_enabled' => $enableLegacyNormalization,
                        'legacy_normalize_formula' => $conversion['formula'],
                        'legacy_maintenance_enabled' => $legacyMaintenanceEnabled,
                    ]);

                    $updated++;
                }
            }
        });

        $this->info("Imported legacy normalization config for {$updated} parameter row(s)");

        if ($skipped > 0) {
            $this->warn("Skipped {$skipped} legacy parameter row(s) with no DAZ match");
        }

        if ($ambiguous > 0) {
            $this->warn("Found {$ambiguous} ambiguous legacy formula row(s)");
        }

        if ($unsafe > 0) {
            $this->error("Skipped formula import for {$unsafe} unsafe legacy row(s)");
        }

        return self::SUCCESS;
    }

    /**
     * @return array<int, array{
     *     parameter_code: string,
     *     parameter_status: string,
     *     parameter_maintenance: string,
     *     parameter_formula: string|null
     * }>
     */
    private function extractLegacyParameterRows(string $contents): array
    {
        if (! preg_match('/INSERT INTO `parameter` .*? VALUES\s*(.+?);/s', $contents, $matches)) {
            return [];
        }

        $tuples = $this->splitSqlTuples($matches[1]);
        $rows = [];

        foreach ($tuples as $tuple) {
            $fields = str_getcsv($tuple, ',', "'", '\\');

            if (count($fields) < 10) {
                continue;
            }

            $rows[] = [
                'parameter_code' => $this->trimSqlValue($fields[1]),
                'parameter_status' => $this->trimSqlValue($fields[6]),
                'parameter_maintenance' => $this->trimSqlValue($fields[7]),
                'parameter_formula' => $this->trimSqlValue($fields[9]),
            ];
        }

        return $rows;
    }

    /**
     * @return array<int, string>
     */
    private function splitSqlTuples(string $values): array
    {
        $tuples = [];
        $buffer = '';
        $depth = 0;
        $inString = false;
        $length = strlen($values);

        for ($index = 0; $index < $length; $index++) {
            $character = $values[$index];
            $previous = $index > 0 ? $values[$index - 1] : null;

            if ($character === "'" && $previous !== '\\') {
                $inString = ! $inString;
            }

            if (! $inString && $character === '(') {
                $depth++;
                if ($depth === 1) {
                    $buffer = '';

                    continue;
                }
            }

            if (! $inString && $character === ')') {
                $depth--;
                if ($depth === 0) {
                    $tuples[] = $buffer;
                    $buffer = '';

                    continue;
                }
            }

            if ($depth >= 1) {
                $buffer .= $character;
            }
        }

        return $tuples;
    }

    private function trimSqlValue(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        if (Str::upper($trimmed) === 'NULL') {
            return null;
        }

        return stripslashes($trimmed);
    }

    private function normalizeLegacyCode(string $code): string
    {
        return match (Str::lower($code)) {
            'laju_alir' => 'Laju_alir',
            default => $code,
        };
    }

    /**
     * @return array{formula: ?string, status: 'ok'|'ambiguous'|'unsafe', message: string|null}
     */
    private function convertLegacyFormula(?string $formula, string $parameterCode): array
    {
        if ($formula === null || trim($formula) === '') {
            return [
                'formula' => null,
                'status' => 'ok',
                'message' => null,
            ];
        }

        if (preg_match('/[`;]/', $formula) === 1) {
            return [
                'formula' => null,
                'status' => 'unsafe',
                'message' => 'contains disallowed SQL-like syntax',
            ];
        }

        $referencedCodes = [];
        $converted = preg_replace_callback(
            '/\$data\[(?:\\\\)?[\'"]([^\'"]+)(?:\\\\)?[\'"]\]/',
            function (array $matches) use ($parameterCode, &$referencedCodes): string {
                $legacyCode = $this->normalizeLegacyCode($matches[1]);
                $referencedCodes[] = $legacyCode;

                if (Str::lower($legacyCode) === Str::lower($parameterCode)) {
                    return '$value';
                }

                if (Str::lower($legacyCode) === 'o2') {
                    return '$O2';
                }

                return '$unsupported';
            },
            $formula
        );

        if ($converted === null) {
            return [
                'formula' => null,
                'status' => 'unsafe',
                'message' => 'regex conversion failed',
            ];
        }

        if (str_contains($converted, '$unsupported')) {
            return [
                'formula' => null,
                'status' => 'ambiguous',
                'message' => collect($referencedCodes)
                    ->filter(fn (string $code): bool => ! in_array(Str::lower($code), [Str::lower($parameterCode), 'o2'], true))
                    ->unique()
                    ->implode(', '),
            ];
        }

        return [
            'formula' => trim($converted),
            'status' => 'ok',
            'message' => null,
        ];
    }
}
