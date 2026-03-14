<?php

use App\Jobs\AggregateSensorData;
use App\Models\Cerobong;
use App\Models\Parameter;
use App\Models\SensorData;
use App\Services\FormulaEvaluationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use function Pest\Laravel\{assertDatabaseHas};

uses(Tests\TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    // Create test cerobong
    $this->cerobong = Cerobong::factory()->create([
        'stack_id' => 1,
        'code' => 'C01',
        'status' => 'active',
    ]);

    // Create test parameter dengan formulas
    $this->parameter = Parameter::factory()->create([
        'cerobong_id' => $this->cerobong->id,
        'code' => 'SO2',
        'name' => 'Sulfur Dioxide',
        'threshold' => 500,
        'unit' => 'mg/Nm3',
        'normalize' => '$value * 0.95',
        'adjust' => '$value + 10',
        'constant' => 5,
        'correction' => true,
        'formula' => '$value * 1.1',
        'status' => 'active',
    ]);

    $this->formulaService = new FormulaEvaluationService();
});

test('aggregation applies formulas to raw data', function () {
    // Insert mock data ke PostgreSQL
    DB::connection('pgsql_qdb')->table('data_realtime')->insert([
        [
            'stack_id' => 1,
            'parameter_code' => 'SO2',
            'value_raw' => 100,
            'value_final' => 100,
            'O2' => 7,
            'waktu' => now()->subMinutes(5),
        ],
        [
            'stack_id' => 1,
            'parameter_code' => 'SO2',
            'value_raw' => 200,
            'value_final' => 200,
            'O2' => 7,
            'waktu' => now()->subMinutes(4),
        ],
        [
            'stack_id' => 1,
            'parameter_code' => 'SO2',
            'value_raw' => 300,
            'value_final' => 300,
            'O2' => 7,
            'waktu' => now()->subMinutes(3),
        ],
    ]);

    // Run aggregation job
    $job = new AggregateSensorData();
    $job->handle();

    // Verify formulas applied
    // Expected calculation:
    // Value 1: 100 * 0.95 + 10 + 5 = 110 → 110 * 1.1 = 121
    // Value 2: 200 * 0.95 + 10 + 5 = 205 → 205 * 1.1 = 225.5
    // Value 3: 300 * 0.95 + 10 + 5 = 300 → 300 * 1.1 = 330
    // Average: (121 + 225.5 + 330) / 3 = 225.5

    $sensorData = SensorData::where('parameter_code', 'SO2')
        ->where('stack_id', 1)
        ->first();

    expect($sensorData)->not->toBeNull();
    expect($sensorData->avg_value)->toBeCloseTo(225.5, 1);
    expect($sensorData->count)->toBe(3);
});

test('aggregation uses value_raw when available', function () {
    // Insert mock data dengan value_raw dan value_final berbeda
    DB::connection('pgsql_qdb')->table('data_realtime')->insert([
        [
            'stack_id' => 1,
            'parameter_code' => 'SO2',
            'value_raw' => 100,  // Raw value yang akan dipakai
            'value_final' => 500, // Final value yang diabaikan
            'O2' => 7,
            'waktu' => now()->subMinutes(5),
        ],
        [
            'stack_id' => 1,
            'parameter_code' => 'SO2',
            'value_raw' => 200,
            'value_final' => 1000,
            'O2' => 7,
            'waktu' => now()->subMinutes(4),
        ],
    ]);

    // Run aggregation job
    $job = new AggregateSensorData();
    $job->handle();

    $sensorData = SensorData::where('parameter_code', 'SO2')
        ->where('stack_id', 1)
        ->first();

    // Expected calculation (using value_raw):
    // Value 1: 100 * 0.95 + 10 + 5 = 110 → 110 * 1.1 = 121
    // Value 2: 200 * 0.95 + 10 + 5 = 205 → 205 * 1.1 = 225.5
    // Average: (121 + 225.5) / 2 = 173.25

    expect($sensorData->avg_value)->toBeCloseTo(173.25, 1);
});

test('aggregation falls back to value_final when value_raw is null', function () {
    // Parameter dengan normalize formula
    $this->parameter->update([
        'normalize' => '$value * 0.9',
        'adjust' => null,
        'constant' => null,
        'correction' => false,
        'formula' => null,
    ]);

    // Insert mock data tanpa value_raw
    DB::connection('pgsql_qdb')->table('data_realtime')->insert([
        [
            'stack_id' => 1,
            'parameter_code' => 'SO2',
            'value_raw' => null,
            'value_final' => 100, // Akan dipakai karena value_raw null
            'O2' => 7,
            'waktu' => now()->subMinutes(5),
        ],
        [
            'stack_id' => 1,
            'parameter_code' => 'SO2',
            'value_raw' => null,
            'value_final' => 200,
            'O2' => 7,
            'waktu' => now()->subMinutes(4),
        ],
    ]);

    // Run aggregation job
    $job = new AggregateSensorData();
    $job->handle();

    $sensorData = SensorData::where('parameter_code', 'SO2')
        ->where('stack_id', 1)
        ->first();

    // Expected calculation (using value_final):
    // Value 1: 100 * 0.9 = 90
    // Value 2: 200 * 0.9 = 180
    // Average: (90 + 180) / 2 = 135

    expect($sensorData->avg_value)->toBe(135.0);
});

test('aggregation handles formula evaluation errors gracefully', function () {
    // Parameter dengan invalid formula (division by zero risk)
    $this->parameter->update([
        'normalize' => '$value / 0', // Invalid formula
        'adjust' => null,
        'constant' => null,
        'correction' => false,
        'formula' => null,
    ]);

    // Insert mock data
    DB::connection('pgsql_qdb')->table('data_realtime')->insert([
        [
            'stack_id' => 1,
            'parameter_code' => 'SO2',
            'value_raw' => 100,
            'value_final' => 100,
            'O2' => 7,
            'waktu' => now()->subMinutes(5),
        ],
    ]);

    // Run aggregation job - should not throw exception
    $job = new AggregateSensorData();
    $job->handle();

    // Verify data still created (with raw value as fallback)
    $sensorData = SensorData::where('parameter_code', 'SO2')
        ->where('stack_id', 1)
        ->first();

    expect($sensorData)->not->toBeNull();
});

test('aggregation applies O2 correction formula correctly', function () {
    // Parameter dengan O2 correction
    $this->parameter->update([
        'normalize' => null,
        'adjust' => null,
        'constant' => null,
        'correction' => true,
        'formula' => '$value * (21 / (21 - $O2))',
    ]);

    // Insert mock data dengan O2 = 7
    DB::connection('pgsql_qdb')->table('data_realtime')->insert([
        [
            'stack_id' => 1,
            'parameter_code' => 'SO2',
            'value_raw' => 400,
            'value_final' => 400,
            'O2' => 7, // 21 / (21 - 7) = 21 / 14 = 1.5
            'waktu' => now()->subMinutes(5),
        ],
    ]);

    // Run aggregation job
    $job = new AggregateSensorData();
    $job->handle();

    $sensorData = SensorData::where('parameter_code', 'SO2')
        ->where('stack_id', 1)
        ->first();

    // Expected: 400 * 1.5 = 600
    expect($sensorData->avg_value)->toBe(600.0);
});

test('aggregation performance is acceptable with formulas', function () {
    // Insert 100 data points
    $data = [];
    for ($i = 0; $i < 100; $i++) {
        $data[] = [
            'stack_id' => 1,
            'parameter_code' => 'SO2',
            'value_raw' => rand(100, 500),
            'value_final' => rand(100, 500),
            'O2' => rand(5, 15),
            'waktu' => now()->subMinutes($i + 1),
        ];
    }

    DB::connection('pgsql_qdb')->table('data_realtime')->insert($data);

    // Run aggregation job dengan performance monitoring
    $startTime = microtime(true);

    $job = new AggregateSensorData();
    $job->handle();

    $duration = (microtime(true) - $startTime) * 1000;

    // Assert: Job should complete dalam reasonable time (< 5 seconds untuk 100 data points)
    expect($duration)->toBeLessThan(5000);

    echo "Aggregation performance: " . round($duration, 2) . "ms for 100 data points\n";

    // Verify data created
    $sensorData = SensorData::where('parameter_code', 'SO2')
        ->where('stack_id', 1)
        ->first();

    expect($sensorData)->not->toBeNull();
    expect($sensorData->count)->toBe(100);
});

test('aggregation updates existing records instead of duplicating', function () {
    // Insert initial data
    DB::connection('pgsql_qdb')->table('data_realtime')->insert([
        [
            'stack_id' => 1,
            'parameter_code' => 'SO2',
            'value_raw' => 100,
            'value_final' => 100,
            'O2' => 7,
            'waktu' => now()->subMinutes(5),
        ],
    ]);

    // Run aggregation job twice
    $job = new AggregateSensorData();
    $job->handle();
    $job->handle();

    // Verify only one record exists
    $count = SensorData::where('parameter_code', 'SO2')
        ->where('stack_id', 1)
        ->count();

    expect($count)->toBe(1);
});
