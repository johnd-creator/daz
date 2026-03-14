<?php

namespace App\Services;

/**
 * Formula Validation Service
 *
 * KONSEP: Service untuk validasi syntax dan safety check formula matematika.
 * Use case:
 * - Validasi formula sebelum disimpan ke database
 * - Cek dangerous functions dan security risks
 * - Berikan feedback errors dan warnings ke user
 * - Prevent runtime errors saat formula dieksekusi
 */
class FormulaValidationService
{
    /**
     * Allowed operators in formulas
     */
    private const ALLOWED_OPERATORS = [
        '+', '-', '*', '/', '%', '**',
        '<', '>', '<=', '>=', '==', '!=',
        '(', ')', ',',
    ];

    /**
     * Allowed functions in formulas
     */
    private const ALLOWED_FUNCTIONS = [
        'abs', 'min', 'max', 'round', 'ceil', 'floor',
        'sqrt', 'pow', 'log', 'log10', 'exp',
        'sin', 'cos', 'tan', 'asin', 'acos', 'atan',
    ];

    /**
     * Allowed variable names
     */
    private const ALLOWED_VARIABLES = [
        'value', 'O2', 'threshold', 'constant',
    ];

    /**
     * Dangerous patterns to detect
     */
    private const DANGEROUS_PATTERNS = [
        'eval', 'exec', 'system', 'passthru', 'shell_exec',
        'include', 'require', 'file_get_contents', 'file_put_contents',
        'fopen', 'fwrite', '`', '\\x', '$_', 'GLOBALS',
        'exit', 'die', 'unset', 'var_dump', 'print_r',
    ];

    /**
     * Validate a formula string.
     *
     * KONSEP: Comprehensive validation untuk formula.
     *
     * @param string $formula Formula to validate
     * @param string $formulaType Type of formula (normalize, adjust, correction, formula)
     * @return array Validation result with status, errors, and warnings
     */
    public function validate(string $formula, string $formulaType = 'formula'): array
    {
        $result = [
            'valid' => true,
            'errors' => [],
            'warnings' => [],
            'normalized_formula' => '',
        ];

        // 1. Check jika formula kosong (valid, tapi mungkin warning)
        if (empty($formula)) {
            $result['warnings'][] = 'Formula is empty. No transformation will be applied.';
            $result['normalized_formula'] = '';
            return $result;
        }

        // 2. Normalize formula (remove extra whitespace)
        $normalized = $this->normalizeFormula($formula);
        $result['normalized_formula'] = $normalized;

        // 3. Check dangerous patterns
        $dangerousErrors = $this->checkDangerousPatterns($normalized);
        if (!empty($dangerousErrors)) {
            $result['valid'] = false;
            $result['errors'] = array_merge($result['errors'], $dangerousErrors);
            return $result;
        }

        // 4. Validate syntax (parentheses matching, dll)
        $syntaxErrors = $this->validateSyntax($normalized);
        if (!empty($syntaxErrors)) {
            $result['valid'] = false;
            $result['errors'] = array_merge($result['errors'], $syntaxErrors);
        }

        // 5. Validate variables
        $variableWarnings = $this->validateVariables($normalized, $formulaType);
        if (!empty($variableWarnings)) {
            $result['warnings'] = array_merge($result['warnings'], $variableWarnings);
        }

        // 6. Validate functions
        $functionErrors = $this->validateFunctions($normalized);
        if (!empty($functionErrors)) {
            $result['valid'] = false;
            $result['errors'] = array_merge($result['errors'], $functionErrors);
        }

        // 7. Check untuk common mistakes
        $commonWarnings = $this->checkCommonMistakes($normalized);
        if (!empty($commonWarnings)) {
            $result['warnings'] = array_merge($result['warnings'], $commonWarnings);
        }

        // 8. Test evaluation dengan sample values (dry run)
        if ($result['valid'] && empty($result['errors'])) {
            $testResult = $this->testEvaluation($normalized);
            if (!$testResult['success']) {
                $result['valid'] = false;
                $result['errors'][] = $testResult['error'];
            }
        }

        return $result;
    }

    /**
     * Normalize formula string.
     */
    private function normalizeFormula(string $formula): string
    {
        // Remove excessive whitespace
        $normalized = preg_replace('/\s+/', ' ', $formula);
        $normalized = trim($normalized);

        return $normalized;
    }

    /**
     * Check untuk dangerous patterns.
     */
    private function checkDangerousPatterns(string $formula): array
    {
        $errors = [];
        $formulaLower = strtolower($formula);

        foreach (self::DANGEROUS_PATTERNS as $pattern) {
            if (str_contains($formulaLower, $pattern)) {
                $errors[] = "Dangerous content detected: '{$pattern}' is not allowed";
            }
        }

        // Check untuk PHP variable syntax yang tidak diizinkan
        if (preg_match('/\$[a-zA-Z_]/', $formula)) {
            // Extract semua variables
            preg_match_all('/\$([a-zA-Z_][a-zA-Z0-9_]*)/', $formula, $matches);
            if (!empty($matches[1])) {
                foreach ($matches[1] as $var) {
                    if (!in_array($var, self::ALLOWED_VARIABLES)) {
                        $errors[] = "Unknown variable: \${$var}. Allowed: " . implode(', ', array_map(fn($v) => "\${$v}", self::ALLOWED_VARIABLES));
                    }
                }
            }
        }

        return $errors;
    }

    /**
     * Validate formula syntax.
     */
    private function validateSyntax(string $formula): array
    {
        $errors = [];

        // Check parentheses matching
        $openCount = substr_count($formula, '(');
        $closeCount = substr_count($formula, ')');

        if ($openCount !== $closeCount) {
            $diff = $openCount - $closeCount;
            if ($diff > 0) {
                $errors[] = "Missing {$diff} closing parenthesis" . ($diff > 1 ? 'es' : '');
            } else {
                $errors[] = "Missing " . abs($diff) . " opening parenthesis" . (abs($diff) > 1 ? 'es' : '');
            }
        }

        // Check untuk empty parentheses
        if (str_contains($formula, '()')) {
            $errors[] = 'Empty parentheses detected';
        }

        // Check untuk consecutive operators
        if (preg_match('/[\+\-\*\/%]{2,}/', $formula)) {
            $errors[] = 'Consecutive operators detected';
        }

        // Check untuk operator di awal/akhir (kecuali negative number)
        $trimmed = trim($formula);
        if (!empty($trimmed)) {
            $firstChar = $trimmed[0];
            $lastChar = $trimmed[strlen($trimmed) - 1];

            if (in_array($lastChar, ['+', '*', '/', '%', '(', ','])) {
                $errors[] = 'Formula cannot end with operator or opening parenthesis';
            }
        }

        return $errors;
    }

    /**
     * Validate variables used in formula.
     */
    private function validateVariables(string $formula, string $formulaType): array
    {
        $warnings = [];

        // Extract semua variables
        preg_match_all('/\$([a-zA-Z_][a-zA-Z0-9_]*)/', $formula, $matches);
        $usedVariables = $matches[1] ?? [];

        // Check jika $value tidak digunakan (warning)
        if (!in_array('value', $usedVariables) && !empty($usedVariables)) {
            $warnings[] = 'Formula does not use $value variable. This may produce constant results.';
        }

        // Check untuk O2 usage di correction formula
        if ($formulaType === 'correction' && !in_array('O2', $usedVariables)) {
            $warnings[] = 'Correction formula typically uses $O2 variable for oxygen reference correction.';
        }

        // Check untuk unknown variables (sudah dicek di checkDangerousPatterns)
        // Tapi tambahkan warning untuk variables yang mungkin tidak available di context
        if (in_array('threshold', $usedVariables)) {
            $warnings[] = 'Using $threshold variable - make sure threshold is configured for this parameter.';
        }

        return $warnings;
    }

    /**
     * Validate functions used in formula.
     */
    private function validateFunctions(string $formula): array
    {
        $errors = [];

        // Extract semua function calls
        preg_match_all('/([a-zA-Z_][a-zA-Z0-9_]*)\s*\(/', $formula, $matches);
        $usedFunctions = $matches[1] ?? [];

        foreach ($usedFunctions as $func) {
            if (!in_array($func, self::ALLOWED_FUNCTIONS)) {
                $errors[] = "Unknown function: {$func}(). Allowed functions: " . implode(', ', array_map(fn($f) => "{$f}()", self::ALLOWED_FUNCTIONS));
            }
        }

        // Check untuk function argument syntax
        // Contoh: min(1,2) valid, tapi min(1 ) juga valid
        foreach ($usedFunctions as $func) {
            if (in_array($func, self::ALLOWED_FUNCTIONS)) {
                // Cek apakah function dipanggil dengan benar
                $pattern = "/{$func}\s*\(/";
                if (preg_match_all($pattern, $formula, $funcMatches)) {
                    // Validasi argument count bisa dilakukan di testEvaluation
                }
            }
        }

        return $errors;
    }

    /**
     * Check untuk common formula mistakes.
     */
    private function checkCommonMistakes(string $formula): array
    {
        $warnings = [];

        // Check untuk division by zero risk
        if (preg_match('/\/\s*\d+\.?\d*\s*\)/', $formula) ||
            preg_match('/\/\s*\d+\.?\d*\s*$/', $formula)) {
            $warnings[] = 'Division by constant detected - ensure divisor is not zero';
        }

        // Check untuk nested functions yang kompleks
        $nestedCount = substr_count($formula, '(');
        if ($nestedCount > 5) {
            $warnings[] = 'Complex nested formula detected - consider simplifying for better performance';
        }

        // Check untuk hardcoded numbers yang besar
        if (preg_match('/\b\d{4,}\b/', $formula)) {
            $warnings[] = 'Large hardcoded number detected - consider using variables instead';
        }

        return $warnings;
    }

    /**
     * Test evaluation dengan sample values (dry run).
     * KONSEP: Coba evaluate formula dengan sample values untuk memastikan tidak ada runtime error.
     */
    private function testEvaluation(string $formula): array
    {
        try {
            $service = new FormulaEvaluationService();

            // Test dengan beberapa sample values
            $testCases = [
                ['value' => 100, 'O2' => 7, 'threshold' => 500, 'constant' => 0],
                ['value' => 0, 'O2' => 0, 'threshold' => 100, 'constant' => 5],
                ['value' => -50, 'O2' => 21, 'threshold' => 200, 'constant' => -10],
            ];

            foreach ($testCases as $testCase) {
                $result = $service->evaluate($formula, $testCase);
                // Jika success, lanjut ke test case berikutnya
            }

            return ['success' => true];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Batch validate multiple formulas.
     * Use case: Validate semua formulas sebelum save parameter.
     */
    public function validateBatch(array $formulas): array
    {
        $results = [];

        foreach ($formulas as $type => $formula) {
            $results[$type] = $this->validate($formula, $type);
        }

        return $results;
    }

    /**
     * Quick validation check (boolean only).
     * Use case: Form validation rules.
     */
    public function quickCheck(string $formula): bool
    {
        $result = $this->validate($formula);
        return $result['valid'];
    }
}
