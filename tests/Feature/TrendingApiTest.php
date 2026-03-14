<?php

use App\Models\Cerobong;
use App\Models\Parameter;
use App\Models\SensorData;
use App\Services\TrendingService;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    DB::connection('pgsql_qdb')->table('data_realtime')->truncate();

    $this->cerobong = Cerobong::factory()->active()->create([
        'code' => 'CB001',
        'name' => 'Cerobong Unit 1',
        'stack_id' => '1',
    ]);

    $this->so2Parameter = Parameter::factory()->so2()->active()->create([
        'cerobong_id' => $this->cerobong->id,
        'normalize' => '$value * 0.5',
        'adjust' => null,
        'constant' => 0,
        'correction' => true,
        'formula' => '$value * (21 / (21 - $O2))',
        'color' => '#ef4444',
    ]);

    $this->o2Parameter = Parameter::factory()->o2()->active()->create([
        'cerobong_id' => $this->cerobong->id,
        'normalize' => null,
        'adjust' => null,
        'constant' => 0,
        'correction' => false,
        'formula' => null,
        'color' => '#3b82f6',
    ]);
});

test('trending options are loaded from active cerobong and parameter data', function () {
    $inactiveCerobong = Cerobong::factory()->create([
        'code' => 'CB999',
        'stack_id' => '999',
        'status' => 'broken',
    ]);

    Parameter::factory()->inactive()->create([
        'cerobong_id' => $this->cerobong->id,
        'code' => 'PM',
    ]);

    Parameter::factory()->active()->create([
        'cerobong_id' => $inactiveCerobong->id,
        'code' => 'PM',
    ]);

    $response = $this->getJson('/api/v1/trending/options');

    $response->assertOk()
        ->assertJsonPath('data.default_stack_id', '1')
        ->assertJsonCount(1, 'data.cerobongs')
        ->assertJsonPath('data.cerobongs.0.stack_id', '1')
        ->assertJsonCount(2, 'data.cerobongs.0.parameters');
});

test('raw trending data uses qdb value_final as canonical operational value', function () {
    DB::connection('pgsql_qdb')->table('data_realtime')->insert([
        [
            'parameter_code' => 'SO2',
            'stack_id' => '1',
            'value' => 100,
            'value_normalisasi' => 100,
            'value_correction' => 0,
            'value_final' => 999,
            'waktu' => '2026-03-14 10:00:00',
        ],
        [
            'parameter_code' => 'O2',
            'stack_id' => '1',
            'value' => 7,
            'value_normalisasi' => 7,
            'value_correction' => 0,
            'value_final' => 7,
            'waktu' => '2026-03-14 10:00:00',
        ],
    ]);

    $response = $this->getJson('/api/v1/trending/data?stack_id=1&parameters[]=SO2&from=2026-03-14&to=2026-03-14&resolution=raw');

    $response->assertOk()
        ->assertJsonPath('meta.data_source', 'qdb_value_final')
        ->assertJsonPath('meta.data_mode', 'adjusted')
        ->assertJsonPath('data.0.parameter_code', 'SO2')
        ->assertJsonPath('data.0.points.0.value', 999);
});

test('raw trending excludes failed transformation rows', function () {
    DB::connection('pgsql_qdb')->table('data_realtime')->insert([
        [
            'parameter_code' => 'SO2',
            'stack_id' => '1',
            'value' => 100,
            'value_normalisasi' => null,
            'value_correction' => null,
            'value_final' => null,
            'transformation_status' => 'failed',
            'waktu' => '2026-03-14 10:00:00',
        ],
        [
            'parameter_code' => 'SO2',
            'stack_id' => '1',
            'value' => 200,
            'value_normalisasi' => 200,
            'value_correction' => null,
            'value_final' => 200,
            'transformation_status' => 'ok',
            'waktu' => '2026-03-14 10:01:00',
        ],
    ]);

    $response = $this->getJson('/api/v1/trending/data?stack_id=1&parameters[]=SO2&from=2026-03-14&to=2026-03-14&resolution=raw');

    $response->assertOk()
        ->assertJsonCount(1, 'data.0.points')
        ->assertJsonPath('data.0.points.0.value', 200);
});

test('5 minute trending uses adjusted sensor_data source', function () {
    DB::connection('pgsql_qdb')->table('data_realtime')->insert([
        [
            'parameter_code' => 'SO2',
            'stack_id' => '1',
            'value' => 88,
            'value_normalisasi' => 88,
            'value_correction' => 0,
            'value_final' => 88,
            'waktu' => '2026-03-14 10:00:00',
        ],
    ]);

    SensorData::factory()->create([
        'parameter_code' => 'SO2',
        'stack_id' => '1',
        'avg_value' => 321.5,
        'min_value' => 320,
        'max_value' => 323,
        'count' => 60,
        'waktu' => '2026-03-14 10:00:00',
    ]);

    $response = $this->getJson('/api/v1/trending/data?stack_id=1&parameters[]=SO2&from=2026-03-14&to=2026-03-14&resolution=5min');

    $response->assertOk()
        ->assertJsonPath('meta.data_source', 'sensor_data')
        ->assertJsonPath('data.0.points.0.value', 321.5);
});

test('statistics endpoint uses the same adjusted dataset as chart data', function () {
    SensorData::factory()->create([
        'parameter_code' => 'SO2',
        'stack_id' => '1',
        'avg_value' => 100,
        'min_value' => 90,
        'max_value' => 110,
        'count' => 60,
        'waktu' => '2026-03-14 10:00:00',
    ]);

    SensorData::factory()->create([
        'parameter_code' => 'SO2',
        'stack_id' => '1',
        'avg_value' => 300,
        'min_value' => 290,
        'max_value' => 310,
        'count' => 60,
        'waktu' => '2026-03-14 10:05:00',
    ]);

    $chartResponse = $this->getJson('/api/v1/trending/data?stack_id=1&parameters[]=SO2&from=2026-03-14&to=2026-03-14&resolution=5min');
    $statisticsResponse = $this->getJson('/api/v1/trending/statistics?stack_id=1&parameters[]=SO2&from=2026-03-14&to=2026-03-14&resolution=5min');

    $chartResponse->assertOk()
        ->assertJsonPath('data.0.points.0.value', 100)
        ->assertJsonPath('data.0.points.1.value', 300);

    $statisticsResponse->assertOk()
        ->assertJsonPath('meta.data_source', 'sensor_data')
        ->assertJsonPath('data.SO2.avg', 200)
        ->assertJsonPath('data.SO2.min', 100)
        ->assertJsonPath('data.SO2.max', 300)
        ->assertJsonPath('data.SO2.count', 2);
});

test('trending cache key changes after parameter formula update', function () {
    $service = app(TrendingService::class);

    $before = $service->generateCacheKey('1', ['SO2'], '2026-03-14 00:00:00', '2026-03-14 23:59:59', '5min');

    $this->so2Parameter->update([
        'normalize' => '$value * 0.8',
    ]);

    $after = $service->generateCacheKey('1', ['SO2'], '2026-03-14 00:00:00', '2026-03-14 23:59:59', '5min');

    expect($before)->not->toBe($after);
});
