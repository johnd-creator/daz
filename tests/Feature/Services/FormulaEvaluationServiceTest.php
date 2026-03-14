<?php

use App\Services\FormulaEvaluationService;
use App\Models\Parameter;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Formula Evaluation Service Tests
 * ========================================================================
 * Test suite untuk FormulaEvaluationService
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

test('throws exception on division by zero', function () {
    expect(fn () => $this->service->evaluate('$value / 0', ['value' => 100]))
        ->toThrow(\InvalidArgumentException::class, 'Division by zero');
});

test('handles empty formula', function () {
    $parameter = Parameter::factory()->create([
        'code' => 'TEST',
        'name' => 'Test Parameter',
        'threshold' => 100,
        'unit' => 'mg/Nm³',
        'correction' => false,
        'status' => 'active',
        'cerobong_id' => 1,
    ]);

    $result = $this->service->applyFormulas(100, $parameter);
    expect($result)->toBe(100.0);
});

