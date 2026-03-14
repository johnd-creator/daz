<?php

use App\Models\Cerobong;
use App\Models\Parameter;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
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
                'last_updated',
            ],
            'meta' => [
                'data_status',
                'last_successful_at',
            ],
        ]);

    expect($payload['meta']['data_status'])->toBeIn(['ok', 'degraded']);
    expect($payload['data']['sensor_status_by_cerobong'])->toHaveKey('CB300');
    expect($payload['data']['sensor_status_by_cerobong']['CB300']['sensor_status'])->toBeIn([
        'connected',
        'disconnected',
        'unknown',
    ]);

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
