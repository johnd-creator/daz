<?php

use App\Jobs\AggregateSensorData;
use App\Models\Cerobong;
use App\Models\Parameter;
use App\Models\SensorData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(Tests\TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    DB::connection('pgsql_qdb')->table('data_realtime')->truncate();

    $this->cerobong = Cerobong::factory()->create([
        'stack_id' => 1,
        'code' => 'C01',
        'status' => 'active',
    ]);

    Parameter::factory()->create([
        'cerobong_id' => $this->cerobong->id,
        'code' => 'SO2',
        'name' => 'Sulfur Dioxide',
        'threshold' => 500,
        'unit' => 'mg/Nm3',
        'status' => 'active',
    ]);
});

test('aggregation uses qdb value_final as canonical operational value', function () {
    DB::connection('pgsql_qdb')->table('data_realtime')->insert([
        [
            'stack_id' => 1,
            'parameter_code' => 'SO2',
            'value' => 100,
            'value_normalisasi' => 110,
            'value_correction' => 121,
            'value_final' => 121,
            'transformation_status' => 'ok',
            'waktu' => now()->subMinutes(5),
        ],
        [
            'stack_id' => 1,
            'parameter_code' => 'SO2',
            'value' => 200,
            'value_normalisasi' => 205,
            'value_correction' => 225.5,
            'value_final' => 225.5,
            'transformation_status' => 'ok',
            'waktu' => now()->subMinutes(4),
        ],
        [
            'stack_id' => 1,
            'parameter_code' => 'SO2',
            'value' => 300,
            'value_normalisasi' => 300,
            'value_correction' => 330,
            'value_final' => 330,
            'transformation_status' => 'ok',
            'waktu' => now()->subMinutes(3),
        ],
    ]);

    (new AggregateSensorData)->handle();

    $sensorData = SensorData::query()
        ->where('parameter_code', 'SO2')
        ->where('stack_id', 1)
        ->first();

    expect($sensorData)->not->toBeNull();
    expect(abs((float) $sensorData->avg_value - 225.5))->toBeLessThan(0.01);
    expect((float) $sensorData->min_value)->toBe(121.0);
    expect((float) $sensorData->max_value)->toBe(330.0);
    expect($sensorData->count)->toBe(3);
});

test('aggregation skips failed transformation rows with null final values', function () {
    DB::connection('pgsql_qdb')->table('data_realtime')->insert([
        [
            'stack_id' => 1,
            'parameter_code' => 'SO2',
            'value' => 100,
            'value_normalisasi' => null,
            'value_correction' => null,
            'value_final' => null,
            'transformation_status' => 'failed',
            'waktu' => now()->subMinutes(5),
        ],
        [
            'stack_id' => 1,
            'parameter_code' => 'SO2',
            'value' => 120,
            'value_normalisasi' => 120,
            'value_correction' => null,
            'value_final' => 120,
            'transformation_status' => 'ok',
            'waktu' => now()->subMinutes(4),
        ],
    ]);

    (new AggregateSensorData)->handle();

    $sensorData = SensorData::query()
        ->where('parameter_code', 'SO2')
        ->where('stack_id', 1)
        ->first();

    expect($sensorData)->not->toBeNull();
    expect((float) $sensorData->avg_value)->toBe(120.0);
    expect($sensorData->count)->toBe(1);
});

test('aggregation updates existing records instead of duplicating', function () {
    DB::connection('pgsql_qdb')->table('data_realtime')->insert([
        [
            'stack_id' => 1,
            'parameter_code' => 'SO2',
            'value' => 100,
            'value_normalisasi' => 100,
            'value_correction' => null,
            'value_final' => 100,
            'transformation_status' => 'ok',
            'waktu' => now()->subMinutes(5),
        ],
    ]);

    $job = new AggregateSensorData;
    $job->handle();
    $job->handle();

    $count = SensorData::query()
        ->where('parameter_code', 'SO2')
        ->where('stack_id', 1)
        ->count();

    expect($count)->toBe(1);
});
