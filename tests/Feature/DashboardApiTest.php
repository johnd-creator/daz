<?php

use App\Models\Cerobong;
use App\Models\Parameter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    Cache::flush();
    DB::connection('pgsql_qdb')->table('data_realtime')->truncate();
});

it('returns dashboard metadata summary with stable keys', function () {
    $activeCerobong = Cerobong::factory()->active()->create([
        'code' => 'CB100',
        'stack_id' => '100',
    ]);

    $maintenanceCerobong = Cerobong::factory()->maintenance()->create([
        'code' => 'CB200',
        'stack_id' => '200',
        'maintenance_from' => now()->subHour(),
        'maintenance_to' => now()->addHour(),
    ]);

    Parameter::factory()->so2()->create(['cerobong_id' => $activeCerobong->id]);
    Parameter::factory()->nox()->create(['cerobong_id' => $maintenanceCerobong->id]);

    $response = $this->getJson('/api/v1/dashboard/summary');

    $response
        ->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.total_cerobongs', 2)
        ->assertJsonPath('data.total_parameters', 2)
        ->assertJsonPath('data.maintenance_cerobongs', 1)
        ->assertJsonMissingPath('data.maintenance_corobongs')
        ->assertJsonStructure([
            'success',
            'data' => [
                'total_cerobongs',
                'active_cerobongs',
                'maintenance_cerobongs',
                'broken_cerobongs',
                'total_parameters',
                'alerts',
                'latest_readings',
                'cerobongs',
            ],
        ]);
});

it('returns live endpoint with stable meta contract', function () {
    Cerobong::factory()->active()->create([
        'code' => 'CB300',
        'stack_id' => '300',
    ]);

    $response = $this->getJson('/api/v1/dashboard/live');
    $payload = $response->json();

    $response
        ->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonStructure([
            'success',
            'data' => [
                'active_cerobongs',
                'maintenance_cerobongs',
                'broken_cerobongs',
                'alerts',
                'latest_readings',
                'sensor_status_by_cerobong',
                'collector_diagnostics_by_cerobong',
                'last_updated',
            ],
            'meta' => [
                'data_status',
                'last_successful_at',
            ],
        ]);

    expect($payload['meta']['data_status'])->toBeIn(['ok', 'degraded']);
    expect($payload['data']['sensor_status_by_cerobong'])->toHaveKey('CB300');
    expect($payload['data']['collector_diagnostics_by_cerobong'])->toHaveKey('CB300');
    expect($payload['data']['sensor_status_by_cerobong']['CB300']['sensor_status'])->toBeIn([
        'connected',
        'disconnected',
        'unknown',
    ]);
    expect($payload['data']['collector_diagnostics_by_cerobong']['CB300']['has_recent_instability'])->toBeBool();

    if ($payload['meta']['data_status'] === 'degraded') {
        expect($payload['meta']['error_code'] ?? null)->toBeIn([
            'qdb_unavailable',
            'pipeline_unavailable',
        ]);
    }
});

it('marks live endpoint as degraded when recent transformations failed', function () {
    $cerobong = Cerobong::factory()->active()->create([
        'code' => 'CB400',
        'stack_id' => '400',
    ]);

    Parameter::factory()->so2()->create(['cerobong_id' => $cerobong->id]);

    DB::connection('pgsql_qdb')->table('data_realtime')->insert([
        [
            'parameter_code' => 'SO2',
            'stack_id' => '400',
            'value' => 500,
            'value_normalisasi' => null,
            'value_correction' => null,
            'value_final' => null,
            'transformation_status' => 'failed',
            'waktu' => now()->subSeconds(5),
        ],
    ]);

    $response = $this->getJson('/api/v1/dashboard/live');

    $response
        ->assertSuccessful()
        ->assertJsonPath('meta.data_status', 'degraded')
        ->assertJsonPath('meta.error_code', 'pipeline_unavailable');
});

it('hides stale ok values when the latest parameter reading failed', function () {
    $cerobong = Cerobong::factory()->active()->create([
        'code' => 'CB500',
        'stack_id' => '500',
    ]);

    Parameter::factory()->so2()->create(['cerobong_id' => $cerobong->id]);

    DB::connection('pgsql_qdb')->table('data_realtime')->insert([
        [
            'parameter_code' => 'SO2',
            'stack_id' => '500',
            'value' => 125.5,
            'value_normalisasi' => 125.5,
            'value_correction' => null,
            'value_final' => 125.5,
            'transformation_status' => 'ok',
            'waktu' => now()->subSeconds(10),
        ],
        [
            'parameter_code' => 'SO2',
            'stack_id' => '500',
            'value' => null,
            'value_normalisasi' => null,
            'value_correction' => null,
            'value_final' => null,
            'transformation_status' => 'failed',
            'waktu' => now()->subSeconds(2),
        ],
    ]);

    $response = $this->getJson('/api/v1/dashboard/live');

    $response
        ->assertSuccessful()
        ->assertJsonPath('data.latest_readings.CB500.SO2', null)
        ->assertJsonPath('data.sensor_status_by_cerobong.CB500.transformation_status', 'failed')
        ->assertJsonPath('data.collector_diagnostics_by_cerobong.CB500.has_recent_instability', true)
        ->assertJsonPath('data.collector_diagnostics_by_cerobong.CB500.unstable_parameters.0.parameter_code', 'SO2')
        ->assertJsonPath('data.collector_diagnostics_by_cerobong.CB500.unstable_parameters.0.latest_status', 'failed')
        ->assertJsonPath('data.collector_diagnostics_by_cerobong.CB500.unstable_parameters.0.stability', 'failing')
        ->assertJsonPath('meta.data_status', 'degraded')
        ->assertJsonPath('meta.error_code', 'pipeline_unavailable');
});

it('marks recovering parameters in collector diagnostics when recent failures are followed by ok data', function () {
    $cerobong = Cerobong::factory()->active()->create([
        'code' => 'CB510',
        'stack_id' => '510',
    ]);

    Parameter::factory()->active()->create([
        'cerobong_id' => $cerobong->id,
        'code' => 'CO',
        'parameter_code' => 'CO',
        'name' => 'Carbon Monoxide',
        'threshold' => 100.00,
        'unit' => 'mg/Nm³',
        'modbus_address' => '3126',
        'modbus_datatype' => 'float32',
        'modbus_register_type' => 'holding',
        'modbus_word_order' => 'big',
        'modbus_byte_order' => 'big',
    ]);

    DB::connection('pgsql_qdb')->table('data_realtime')->insert([
        [
            'parameter_code' => 'CO',
            'stack_id' => '510',
            'value' => null,
            'value_normalisasi' => null,
            'value_correction' => null,
            'value_final' => null,
            'transformation_status' => 'failed',
            'waktu' => now()->subSeconds(15),
        ],
        [
            'parameter_code' => 'CO',
            'stack_id' => '510',
            'value' => 2142.975,
            'value_normalisasi' => 2142.975,
            'value_correction' => null,
            'value_final' => 2142.975,
            'transformation_status' => 'ok',
            'waktu' => now()->subSeconds(2),
        ],
    ]);

    $this->getJson('/api/v1/dashboard/live')
        ->assertSuccessful()
        ->assertJsonPath('data.collector_diagnostics_by_cerobong.CB510.has_recent_instability', true)
        ->assertJsonPath('data.collector_diagnostics_by_cerobong.CB510.unstable_parameters.0.parameter_code', 'CO')
        ->assertJsonPath('data.collector_diagnostics_by_cerobong.CB510.unstable_parameters.0.latest_status', 'ok')
        ->assertJsonPath('data.collector_diagnostics_by_cerobong.CB510.unstable_parameters.0.stability', 'recovering')
        ->assertJsonPath('data.collector_diagnostics_by_cerobong.CB510.unstable_parameters.0.recent_failed_count', 1)
        ->assertJsonPath('data.collector_diagnostics_by_cerobong.CB510.unstable_parameters.0.recent_ok_count', 1);
});

it('returns fresh raw readings while keeping metadata cache-safe', function () {
    $cerobong = Cerobong::factory()->active()->create([
        'code' => 'CB600',
        'stack_id' => '600',
    ]);

    Parameter::factory()->so2()->create(['cerobong_id' => $cerobong->id]);

    DB::connection('pgsql_qdb')->table('data_realtime')->insert([
        [
            'parameter_code' => 'SO2',
            'stack_id' => '600',
            'value' => 100.123,
            'value_normalisasi' => 100.123,
            'value_correction' => null,
            'value_final' => 100.123,
            'transformation_status' => 'ok',
            'waktu' => now()->subSeconds(10),
        ],
    ]);

    $this->getJson('/api/v1/dashboard/raw')
        ->assertSuccessful()
        ->assertJsonPath('data.cerobongs.0.code', 'CB600')
        ->assertJsonPath('data.readings.CB600.SO2.value_raw', 100.12)
        ->assertJsonPath('data.readings.CB600.SO2.value_final', 100.12);

    DB::connection('pgsql_qdb')->table('data_realtime')->insert([
        [
            'parameter_code' => 'SO2',
            'stack_id' => '600',
            'value' => 222.456,
            'value_normalisasi' => 222.456,
            'value_correction' => null,
            'value_final' => 222.456,
            'transformation_status' => 'ok',
            'waktu' => now()->subSecond(),
        ],
    ]);

    $this->getJson('/api/v1/dashboard/raw')
        ->assertSuccessful()
        ->assertJsonPath('data.cerobongs.0.code', 'CB600')
        ->assertJsonPath('data.readings.CB600.SO2.value_raw', 222.46)
        ->assertJsonPath('data.readings.CB600.SO2.value_final', 222.46);
});
