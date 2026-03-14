<?php

use App\Services\FormulaEvaluationService;

/**
 * Formula Evaluation Service Tests
 * ========================================================================
 * Test suite untuk FormulaEvaluationService (Unit Tests - No Database)
 */

beforeEach(function () {
    $this->service = new FormulaEvaluationService();
});

/**
 * Test Basic Arithmetic Operations
 */
test('can evaluate simple addition', function () {
    $result = $this->service->evaluate('$value + 10', ['value' => 100]);
    expect($result)->toBe(110.0);
});

test('can evaluate simple subtraction', function () {
    $result = $this->service->evaluate('$value - 10', ['value' => 100]);
    expect($result)->toBe(90.0);
});

test('can evaluate simple multiplication', function () {
    $result = $this->service->evaluate('$value * 2', ['value' => 50]);
    expect($result)->toBe(100.0);
});

test('can evaluate simple division', function () {
    $result = $this->service->evaluate('$value / 2', ['value' => 100]);
    expect($result)->toBe(50.0);
});

test('can evaluate power operation', function () {
    $result = $this->service->evaluate('$value ** 2', ['value' => 5]);
    expect($result)->toBe(25.0);
});

test('can evaluate complex expression with operator precedence', function () {
    $result = $this->service->evaluate('$value + 10 * 2', ['value' => 50]);
    expect($result)->toBe(70.0);
});

test('can evaluate expression with parentheses', function () {
    $result = $this->service->evaluate('($value + 10) * 2', ['value' => 50]);
    expect($result)->toBe(120.0);
});

/**
 * Test Mathematical Functions
 */
test('can evaluate abs function', function () {
    $result = $this->service->evaluate('abs($value)', ['value' => -100]);
    expect($result)->toBe(100.0);
});

test('can evaluate min function', function () {
    $result = $this->service->evaluate('min($value, 50)', ['value' => 100]);
    expect($result)->toBe(50.0);
});

test('can evaluate max function', function () {
    $result = $this->service->evaluate('max($value, 50)', ['value' => 30]);
    expect($result)->toBe(50.0);
});

test('can evaluate round function', function () {
    $result = $this->service->evaluate('round($value)', ['value' => 99.6]);
    expect($result)->toBe(100.0);
});

test('can evaluate sqrt function', function () {
    $result = $this->service->evaluate('sqrt($value)', ['value' => 100]);
    expect($result)->toBe(10.0);
});

test('can evaluate pow function', function () {
    $result = $this->service->evaluate('pow($value, 3)', ['value' => 5]);
    expect($result)->toBe(125.0);
});

/**
 * Test Multiple Variables
 */
test('can inject multiple variables', function () {
    $result = $this->service->evaluate('$value + $O2', [
        'value' => 100,
        'O2' => 10,
    ]);
    expect($result)->toBe(110.0);
});

test('can use threshold variable', function () {
    $result = $this->service->evaluate('$value / $threshold', [
        'value' => 200,
        'threshold' => 100,
    ]);
    expect($result)->toBe(2.0);
});

/**
 * Test Security - Dangerous Content Rejection
 */
test('rejects eval function', function () {
    expect(fn () => $this->service->evaluate('eval("system(\"ls\")")', ['value' => 100]))
        ->toThrow(\InvalidArgumentException::class);
});

test('rejects system function', function () {
    expect(fn () => $this->service->evaluate('system("ls")', ['value' => 100]))
        ->toThrow(\InvalidArgumentException::class);
});

test('rejects exec function', function () {
    expect(fn () => $this->service->evaluate('exec("ls")', ['value' => 100]))
        ->toThrow(\InvalidArgumentException::class);
});

test('rejects shell_exec function', function () {
    expect(fn () => $this->service->evaluate('shell_exec("ls")', ['value' => 100]))
        ->toThrow(\InvalidArgumentException::class);
});

test('rejects backtick operator', function () {
    expect(fn () => $this->service->evaluate('`ls`', ['value' => 100]))
        ->toThrow(\InvalidArgumentException::class);
});

test('rejects variable injection', function () {
    expect(fn () => $this->service->evaluate('$_GET["x"]', ['value' => 100]))
        ->toThrow(\InvalidArgumentException::class);
});

/**
 * Test Edge Cases
 */
test('throws exception on division by zero', function () {
    expect(fn () => $this->service->evaluate('$value / 0', ['value' => 100]))
        ->toThrow(\InvalidArgumentException::class, 'Division by zero');
});

test('handles empty formula', function () {
    $result = $this->service->evaluate('', ['value' => 100]);
    expect($result)->toBe(100.0);
});

test('handles negative numbers', function () {
    $result = $this->service->evaluate('$value + -10', ['value' => 100]);
    expect($result)->toBe(90.0);
});

test('handles decimal numbers', function () {
    $result = $this->service->evaluate('$value * 1.5', ['value' => 100]);
    expect($result)->toBe(150.0);
});

test('handles scientific notation', function () {
    $result = $this->service->evaluate('$value * 1e2', ['value' => 5]);
    expect($result)->toBe(500.0);
});

/**
 * Test Complex Real-world Scenarios
 */
test('can handle O2 correction formula', function () {
    $result = $this->service->evaluate('$value * ((21 - $O2) / (21 - 10))', [
        'value' => 400,
        'O2' => 7,
    ]);
    expect($result)->toBeGreaterThan(400);
});

test('can clamp values using min and max', function () {
    $result = $this->service->evaluate('max(min($value, 21), 0)', ['value' => 25]);
    expect($result)->toBe(21.0);
});

test('can handle threshold-based adjustment', function () {
    $result = $this->service->evaluate('min($value, $threshold * 2)', [
        'value' => 700,
        'threshold' => 300,
    ]);
    expect($result)->toBe(600.0);
});
