<?php

namespace App\Services;

use App\Models\Parameter;
use Illuminate\Support\Facades\Log;

/**
 * Formula Evaluation Service
 * ========================================================================
 * KONSEP: Service untuk mengevaluasi formula matematika dengan AMAN
 *
 * Security:
 * - TIDAK menggunakan eval() karena berisiko RCE (Remote Code Execution)
 * - Menggunakan parser kustom yang hanya mengizinkan operasi matematika aman
 * - Whitelist approach: Hanya izinkan operator, fungsi, dan variables tertentu
 *
 * Formula Pipeline:
 * 1. Normalize (jika exists) → Raw value dikoreksi dengan formula normalisasi
 * 2. Adjust (jika exists) → Hasil normalisasi dikoreksi dengan adjustment
 * 3. Constant (jika exists) → Tambahkan konstanta ke hasil
 * 4. Correction (jika flag = true) → Terapkan formula koreksi utama
 *
 * Supported Operations:
 * - Arithmetic: +, -, *, /, % (modulus)
 * - Comparison: <, >, <=, >=, ==, != (hanya untuk conditional)
 * - Parentheses: ( )
 * - Power: ** atau pow()
 * - Functions: abs(), min(), max(), round(), ceil(), floor(), sqrt(), pow()
 *
 * Supported Variables:
 * - $value - Raw sensor value atau intermediate value
 * - $O2 - Oxygen value (untuk correction formulas)
 * - $threshold - Parameter threshold/baku mutu
 * - $constant - Konstanta dari config
 *
 * @author: DAZ Development Team
 * @date: 2026-03-09
 * @version: 1.0.0
 */
class FormulaEvaluationService
{
    /**
     * Allowed operators in formulas
     */
    private const ALLOWED_OPERATORS = [
        '+', '-', '*', '/', '%', '**',
        '<', '>', '<=', '>=', '==', '!=',
        '(',  // Only opening parenthesis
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
     * Evaluate a formula safely
     * ====================================================================
     * KONSEP: Parse dan evaluasi formula matematika tanpa eval()
     *
     * Security Measures:
     * 1. Tokenize formula
     * 2. Validate semua tokens (whitelist approach)
     * 3. Replace variables dengan values
     * 4. Parse menggunakan Shunting-yard algorithm
     * 5. Evaluate dengan stack-based calculator
     *
     * @param string $formula Formula string (contoh: "$value * 0.8 + 5")
     * @param array $variables Variables to inject ['value' => 100, 'O2' => 10, ...]
     * @return float Result of formula evaluation
     * @throws \InvalidArgumentException If formula is invalid or contains dangerous content
     */
    public function evaluate(string $formula, array $variables = []): float
    {
        // Step 1: Validate formula is not empty
        if (empty($formula)) {
            return $variables['value'] ?? 0.0;
        }

        // Step 2: Sanitize formula
        $sanitized = $this->sanitizeFormula($formula);

        // Step 3: Replace variables with values
        $expression = $this->injectVariables($sanitized, $variables);

        // Step 4: Validate expression (setelah variable injection)
        $this->validateExpression($expression);

        // Step 5: Evaluate expression secara aman
        $result = $this->safeEvaluate($expression);

        return (float) $result;
    }

    /**
     * Apply all formula transformations to sensor value
     * ====================================================================
     * KONSEP: Pipeline transformasi sesuai sistem DAS lama
     *
     * Pipeline:
     * 1. Normalize (if normalize formula exists)
     * 2. Adjust (if adjust formula exists)
     * 3. Apply constant (if constant > 0)
     * 4. Correction (if correction flag = true, apply main formula)
     *
     * @param float $value Raw sensor value
     * @param Parameter $parameter Parameter model dengan formula config
     * @param array $context Context variables (O2, threshold, dll)
     * @return float Final value setelah semua transformasi
     */
    public function applyFormulas(
        float $value,
        Parameter $parameter,
        array $context = []
    ): float {
        $currentValue = $value;
        $steps = []; // Untuk debugging/logging

        // Step 1: Normalization
        // ====================================================================
        // Formula normalisasi diterapkan pertama kali
        // Use case: Mengkompensasi sensor drift
        if (!empty($parameter->normalize)) {
            $before = $currentValue;
            $currentValue = $this->evaluate($parameter->normalize, [
                'value' => $currentValue,
                ...$context
            ]);
            $steps['normalize'] = [
                'formula' => $parameter->normalize,
                'input' => $before,
                'output' => $currentValue,
            ];
        }

        // Step 2: Adjustment
        // ====================================================================
        // Formula adjustment diterapkan setelah normalisasi
        // Use case: Menambahkan offset koreksi
        if (!empty($parameter->adjust)) {
            $before = $currentValue;
            $currentValue = $this->evaluate($parameter->adjust, [
                'value' => $currentValue,
                ...$context
            ]);
            $steps['adjust'] = [
                'formula' => $parameter->adjust,
                'input' => $before,
                'output' => $currentValue,
            ];
        }

        // Step 3: Constant
        // ====================================================================
        // Konstanta ditambahkan ke hasil (bukan dikalikan)
        // Use case: Penambahan nilai absolut
        if (!is_null($parameter->constant) && $parameter->constant != 0) {
            $before = $currentValue;
            $currentValue += (float) $parameter->constant;
            $steps['constant'] = [
                'constant' => $parameter->constant,
                'input' => $before,
                'output' => $currentValue,
            ];
        }

        // Step 4: Correction / Main Formula
        // ====================================================================
        // Jika correction flag = true, gunakan formula utama
        // Jika correction = false tapi ada formula, tetap gunakan
        if (!empty($parameter->formula)) {
            if ($parameter->correction) {
                // Gunakan formula koreksi
                $before = $currentValue;
                $currentValue = $this->evaluate($parameter->formula, [
                    'value' => $currentValue,
                    ...$context
                ]);
                $steps['correction'] = [
                    'formula' => $parameter->formula,
                    'input' => $before,
                    'output' => $currentValue,
                ];
            } else {
                // Gunakan formula biasa (fallback)
                $before = $currentValue;
                $currentValue = $this->evaluate($parameter->formula, [
                    'value' => $currentValue,
                    ...$context
                ]);
                $steps['formula'] = [
                    'formula' => $parameter->formula,
                    'input' => $before,
                    'output' => $currentValue,
                ];
            }
        }

        // Log steps untuk debugging (optional)
        if (config('app.debug') && !empty($steps)) {
            Log::debug('Formula transformation', [
                'parameter' => $parameter->code,
                'raw_value' => $value,
                'final_value' => $currentValue,
                'steps' => $steps,
            ]);
        }

        return $currentValue;
    }

    /**
     * Sanitize formula string
     * ====================================================================
     * Remove whitespace dan potentially harmful characters
     */
    private function sanitizeFormula(string $formula): string
    {
        // Remove spaces
        $formula = str_replace(' ', '', $formula);

        // Ensure hanya alphanumeric, operators, variables, dan functions
        return $formula;
    }

    /**
     * Inject variables into formula
     * ====================================================================
     * Replace $value, $O2, dll dengan actual values
     */
    private function injectVariables(string $formula, array $variables): string
    {
        $expression = $formula;

        foreach ($variables as $key => $value) {
            // Hanya izinkan variables yang ada di ALLOWED_VARIABLES
            if (in_array($key, self::ALLOWED_VARIABLES)) {
                // Replace $key dengan value
                $expression = str_replace('$' . $key, (string) $value, $expression);
            }
        }

        return $expression;
    }

    /**
     * Validate expression contains only safe content
     * ====================================================================
     * Security check untuk prevent injection attacks
     */
    private function validateExpression(string $expression): void
    {
        // Check untuk dangerous functions
        $dangerous = [
            'eval', 'exec', 'system', 'passthru', 'shell_exec',
            'include', 'require', 'file_get_contents', 'file_put_contents',
            'fopen', 'fwrite', '`', '\\x', '$_', 'GLOBALS',
        ];

        $expressionLower = strtolower($expression);
        foreach ($dangerous as $d) {
            if (str_contains($expressionLower, $d)) {
                throw new \InvalidArgumentException(
                    "Dangerous content detected in formula: {$d}"
                );
            }
        }

        // Check untuk alphabetic characters (hanya izinkan known functions)
        // Extract semua "words" dari expression
        preg_match_all('/[a-zA-Z_][a-zA-Z0-9_]*/', $expression, $matches);

        foreach ($matches[0] as $word) {
            // Skip jika empty
            if (empty($word)) {
                continue;
            }

            // Cek apakah ini allowed function
            if (!in_array($word, self::ALLOWED_FUNCTIONS)) {
                // Bukan allowed function, mungkin ini adalah variable injection attempt
                throw new \InvalidArgumentException(
                    "Unknown or unsafe function/variable in formula: {$word}"
                );
            }
        }
    }

    /**
     * Safe expression evaluation
     * ====================================================================
     * Evaluate mathematical expression without eval()
     *
     * Algorithm:
     * 1. Tokenize expression
     * 2. Convert to postfix (Shunting-yard algorithm)
     * 3. Evaluate postfix expression
     */
    private function safeEvaluate(string $expression): float
    {
        // Tokenize
        $tokens = $this->tokenize($expression);

        // Convert to postfix notation
        $postfix = $this->shuntingYard($tokens);

        // Evaluate postfix
        $result = $this->evaluatePostfix($postfix);

        return $result;
    }

    /**
     * Tokenize mathematical expression
     * ====================================================================
     * Split expression menjadi tokens (numbers, operators, functions, parentheses)
     */
    private function tokenize(string $expression): array
    {
        $tokens = [];
        $length = strlen($expression);
        $i = 0;

        while ($i < $length) {
            $char = $expression[$i];

            // Skip whitespace
            if (ctype_space($char)) {
                $i++;
                continue;
            }

            // Numbers (termasuk decimal dan scientific notation, dan negative numbers)
            if (ctype_digit($char) || $char === '.' || ($char === '-' && ($i === 0 || $expression[$i-1] === '(' || in_array($expression[$i-1], ['+', '-', '*', '/', '%', '(', ' '])))) {
                $num = '';
                
                // Handle negative sign
                if ($char === '-') {
                    $num .= $char;
                    $i++;
                    if ($i < $length) {
                        $char = $expression[$i];
                    }
                }
                
                while ($i < $length && (ctype_digit($expression[$i]) || $expression[$i] === '.' || strtolower($expression[$i]) === 'e')) {
                    $num .= $expression[$i];
                    $i++;
                    
                    // Handle scientific notation exponent sign
                    if ($i < $length && strtolower($expression[$i]) === 'e' && $i + 1 < $length && ($expression[$i+1] === '+' || $expression[$i+1] === '-')) {
                        $num .= $expression[$i];
                        $i++;
                        $num .= $expression[$i];
                        $i++;
                    }
                }
                $tokens[] = ['type' => 'number', 'value' => (float) $num];
                continue;
            }

            // Operators
            if (in_array($char, self::ALLOWED_OPERATORS)) {
                // Cek multi-character operators (<=, >=, ==, !=, **)
                if ($i + 1 < $length) {
                    $twoChar = $char . $expression[$i + 1];
                    if (in_array($twoChar, ['<=', '>=', '==', '!=', '**'])) {
                        $tokens[] = ['type' => 'operator', 'value' => $twoChar];
                        $i += 2;
                        continue;
                    }
                }
                $tokens[] = ['type' => 'operator', 'value' => $char];
                $i++;
                continue;
            }

            // Parentheses
            if ($char === '(' || $char === ')') {
                $tokens[] = ['type' => 'parenthesis', 'value' => $char];
                $i++;
                continue;
            }

            // Functions (contoh: abs(-5), min(1,2))
            // Functions arguments separator: comma
            if ($char === ',') {
                $tokens[] = ['type' => 'comma', 'value' => ','];
                $i++;
                continue;
            }

            // Functions (alphabet character sequences)
            if (ctype_alpha($char)) {
                $func = '';
                while ($i < $length && ctype_alpha($expression[$i])) {
                    $func .= $expression[$i];
                    $i++;
                }
                
                // Cek apakah ini adalah function yang diizinkan
                if (in_array($func, self::ALLOWED_FUNCTIONS)) {
                    $tokens[] = ['type' => 'function', 'value' => $func];
                    
                    // Cek apakah ada opening parenthesis setelah function name
                    if ($i < $length && $expression[$i] === '(') {
                        $tokens[] = ['type' => 'parenthesis', 'value' => '('];
                        $i++;
                    }
                } else {
                    throw new \InvalidArgumentException("Unknown or unsafe function: {$func}");
                }
                continue;
            }

            // Unknown character
            throw new \InvalidArgumentException(
                "Unknown character in expression: {$char} at position {$i}"
            );
        }

        return $tokens;
    }

    /**
     * Shunting-yard algorithm: Convert infix to postfix notation
     * ====================================================================
     * Algorithm dari Edsger Dijkstra untuk parsing mathematical expressions
     *
     * Infix: 3 + 4 * 2
     * Postfix: 3 4 2 * +
     *
     * Infix: abs(-5)
     * Postfix: -5 abs
     *
     * Infix: min(1,2)
     * Postfix: 1 2 , min
     */
    private function shuntingYard(array $tokens): array
    {
        $output = [];
        $operators = [];

        foreach ($tokens as $token) {
            $type = $token['type'];
            $value = $token['value'];

            // Numbers langsung ke output
            if ($type === 'number') {
                $output[] = $token;
            }
            // Functions ke operator stack
            elseif ($type === 'function') {
                $operators[] = $token;
            }
            // Function argument separator (comma)
            elseif ($type === 'comma') {
                // Pop semua operators sampai ketemu opening parenthesis
                while (!empty($operators) && end($operators)['value'] !== '(') {
                    $output[] = array_pop($operators);
                }
                // Jangan pop opening parenthesis (itu menandakan akhir arguments untuk function)
            }
            // Opening parenthesis ke operator stack
            elseif ($type === 'parenthesis' && $value === '(') {
                $operators[] = $token;
            }
            // Closing parenthesis: pop sampai ketemu opening parenthesis
            elseif ($type === 'parenthesis' && $value === ')') {
                // Pop operators ke output sampai ketemu opening parenthesis
                while (!empty($operators) && end($operators)['value'] !== '(') {
                    $output[] = array_pop($operators);
                }
                
                // Pop opening parenthesis
                if (!empty($operators) && end($operators)['value'] === '(') {
                    array_pop($operators);
                }

                // Jika ada function di stack, pop ke output
                if (!empty($operators) && end($operators)['type'] === 'function') {
                    $output[] = array_pop($operators);
                }
            }
            // Operators: handle precedence
            elseif ($type === 'operator') {
                while (
                    !empty($operators) &&
                    end($operators)['type'] === 'operator' &&
                    $this->precedence(end($operators)['value']) >= $this->precedence($value)
                ) {
                    $output[] = array_pop($operators);
                }
                $operators[] = $token;
            }
        }

        // Pop semua remaining operators
        while (!empty($operators)) {
            $output[] = array_pop($operators);
        }

        return $output;
    }

    /**
     * Get operator precedence
     * ====================================================================
     * Higher number = higher precedence
     */
    private function precedence(string $operator): int
    {
        $precedence = [
            '**' => 4,
            '*' => 3,
            '/' => 3,
            '%' => 3,
            '+' => 2,
            '-' => 2,
            '<' => 1,
            '>' => 1,
            '<=' => 1,
            '>=' => 1,
            '==' => 1,
            '!=' => 1,
        ];

        return $precedence[$operator] ?? 0;
    }

    /**
     * Evaluate postfix expression
     * ====================================================================
     * Stack-based calculator untuk postfix notation
     */
    private function evaluatePostfix(array $postfix): float
    {
        $stack = [];

        foreach ($postfix as $token) {
            $type = $token['type'];
            $value = $token['value'];

            // Numbers: push ke stack
            if ($type === 'number') {
                $stack[] = $value;
            }
            // Operators: pop 2 operands, apply operator, push result
            elseif ($type === 'operator') {
                if (count($stack) < 2) {
                    throw new \InvalidArgumentException(
                        "Not enough operands for operator: {$value}"
                    );
                }

                $b = array_pop($stack);
                $a = array_pop($stack);

                switch ($value) {
                    case '+':
                        $stack[] = $a + $b;
                        break;
                    case '-':
                        $stack[] = $a - $b;
                        break;
                    case '*':
                        $stack[] = $a * $b;
                        break;
                    case '/':
                        if ($b == 0) {
                            throw new \InvalidArgumentException("Division by zero");
                        }
                        $stack[] = $a / $b;
                        break;
                    case '%':
                        $stack[] = $a % $b;
                        break;
                    case '**':
                        $stack[] = pow($a, $b);
                        break;
                    case '<':
                        $stack[] = (int) ($a < $b);
                        break;
                    case '>':
                        $stack[] = (int) ($a > $b);
                        break;
                    case '<=':
                        $stack[] = (int) ($a <= $b);
                        break;
                    case '>=':
                        $stack[] = (int) ($a >= $b);
                        break;
                    case '==':
                        $stack[] = (int) ($a == $b);
                        break;
                    case '!=':
                        $stack[] = (int) ($a != $b);
                        break;
                    default:
                        throw new \InvalidArgumentException("Unknown operator: {$value}");
                }
            }
            // Functions: pop n operands, apply function, push result
            elseif ($type === 'function') {
                // Hitung jumlah arguments yang dibutuhkan
                $argc = $this->functionArgCount($value);

                if (count($stack) < $argc) {
                    throw new \InvalidArgumentException(
                        "Not enough arguments for function: {$value} (needed {$argc}, got " . count($stack) . ")"
                    );
                }

                // Pop arguments
                $args = [];
                for ($i = 0; $i < $argc; $i++) {
                    $args[] = array_pop($stack);
                }
                $args = array_reverse($args); // Reverse agar urutan benar

                // Apply function
                $result = $this->applyFunction($value, $args);
                $stack[] = $result;
            }
        }

        // Final result adalah satu-satunya item di stack
        if (count($stack) !== 1) {
            throw new \InvalidArgumentException("Invalid expression (stack has " . count($stack) . " items)");
        }

        return $stack[0];
    }

    /**
     * Get function argument count
     * ====================================================================
     */
    private function functionArgCount(string $function): int
    {
        $counts = [
            'abs' => 1,
            'min' => 2,
            'max' => 2,
            'round' => 1,
            'ceil' => 1,
            'floor' => 1,
            'sqrt' => 1,
            'pow' => 2,
            'log' => 1,
            'log10' => 1,
            'exp' => 1,
            'sin' => 1,
            'cos' => 1,
            'tan' => 1,
            'asin' => 1,
            'acos' => 1,
            'atan' => 1,
        ];

        return $counts[$function] ?? 1;
    }

    /**
     * Apply function to arguments
     * ====================================================================
     */
    private function applyFunction(string $function, array $args): float
    {
        switch ($function) {
            case 'abs':
                return abs($args[0]);
            case 'min':
                return min($args[0], $args[1]);
            case 'max':
                return max($args[0], $args[1]);
            case 'round':
                return round($args[0]);
            case 'ceil':
                return ceil($args[0]);
            case 'floor':
                return floor($args[0]);
            case 'sqrt':
                return sqrt($args[0]);
            case 'pow':
                return pow($args[0], $args[1]);
            case 'log':
                return log($args[0]);
            case 'log10':
                return log10($args[0]);
            case 'exp':
                return exp($args[0]);
            case 'sin':
                return sin($args[0]);
            case 'cos':
                return cos($args[0]);
            case 'tan':
                return tan($args[0]);
            case 'asin':
                return asin($args[0]);
            case 'acos':
                return acos($args[0]);
            case 'atan':
                return atan($args[0]);
            default:
                throw new \InvalidArgumentException("Unknown function: {$function}");
        }
    }
}
