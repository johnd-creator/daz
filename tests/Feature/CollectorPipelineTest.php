<?php

use App\Models\Cerobong;
use App\Models\Parameter;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    DB::connection('pgsql_qdb')->table('data_realtime')->truncate();

    $this->cerobong = Cerobong::factory()->active()->create([
        'code' => 'CB001',
        'stack_id' => '1',
    ]);
});

test('collector transform endpoint returns staged values and ok status', function () {
    Parameter::factory()->active()->create([
        'cerobong_id' => $this->cerobong->id,
        'code' => 'SO2',
        'legacy_normalization_enabled' => true,
        'legacy_normalize_formula' => '$value * 0.5',
        'normalize' => null,
        'adjust' => null,
        'constant' => 0,
        'correction' => false,
        'formula' => null,
    ]);

    $response = $this->postJson('/api/v1/collector/transform-batch', [
        'stack_id' => '1',
        'waktu' => '2026-03-15T10:00:00+07:00',
        'readings' => [
            'SO2' => 100,
        ],
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('meta.transformation_status', 'ok')
        ->assertJsonPath('data.SO2.value', 100)
        ->assertJsonPath('data.SO2.transformation_status', 'ok');

    expect((float) $response->json('data.SO2.value_normalisasi'))->toBeGreaterThan(0.0);
    expect((float) $response->json('data.SO2.value_final'))->toBeGreaterThan(0.0);
});

test('collector transform endpoint marks failed parameters explicitly', function () {
    Parameter::factory()->active()->create([
        'cerobong_id' => $this->cerobong->id,
        'code' => 'SO2',
        'legacy_normalization_enabled' => true,
        'legacy_normalize_formula' => '$value / 0',
        'normalize' => null,
        'adjust' => null,
        'constant' => 0,
        'correction' => false,
        'formula' => null,
    ]);

    $response = $this->postJson('/api/v1/collector/transform-batch', [
        'stack_id' => '1',
        'waktu' => '2026-03-15T10:00:00+07:00',
        'readings' => [
            'SO2' => 100,
        ],
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('meta.transformation_status', 'failed')
        ->assertJsonPath('data.SO2.transformation_status', 'failed')
        ->assertJsonPath('data.SO2.value', 100)
        ->assertJsonPath('data.SO2.value_normalisasi', null)
        ->assertJsonPath('data.SO2.value_final', null);
});

test('collector transform endpoint preserves null raw readings as failed values', function () {
    Parameter::factory()->active()->create([
        'cerobong_id' => $this->cerobong->id,
        'code' => 'SO2',
        'legacy_normalization_enabled' => true,
        'legacy_normalize_formula' => '$value * 0.5',
        'normalize' => null,
        'adjust' => null,
        'constant' => 0,
        'correction' => false,
        'formula' => null,
    ]);

    $response = $this->postJson('/api/v1/collector/transform-batch', [
        'stack_id' => '1',
        'waktu' => '2026-03-15T10:00:00+07:00',
        'readings' => [
            'SO2' => null,
        ],
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('meta.transformation_status', 'failed')
        ->assertJsonPath('data.SO2.value', null)
        ->assertJsonPath('data.SO2.value_normalisasi', null)
        ->assertJsonPath('data.SO2.value_final', null)
        ->assertJsonPath('data.SO2.transformation_status', 'failed');
});

test('collector transform endpoint keeps failed co readings null instead of zero', function () {
    Parameter::factory()->active()->create([
        'cerobong_id' => $this->cerobong->id,
        'code' => 'CO',
        'parameter_code' => 'CO',
        'legacy_normalization_enabled' => true,
        'legacy_normalize_formula' => '$value * 0.5',
        'normalize' => null,
        'adjust' => null,
        'constant' => 0,
        'correction' => false,
        'formula' => null,
    ]);

    $response = $this->postJson('/api/v1/collector/transform-batch', [
        'stack_id' => '1',
        'waktu' => '2026-03-16T10:00:00+07:00',
        'readings' => [
            'CO' => null,
        ],
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('meta.transformation_status', 'failed')
        ->assertJsonPath('data.CO.value', null)
        ->assertJsonPath('data.CO.value_normalisasi', null)
        ->assertJsonPath('data.CO.value_final', null)
        ->assertJsonPath('data.CO.transformation_status', 'failed');
});

test('collector transform endpoint marks zero co readings as failed operationally', function () {
    Parameter::factory()->active()->create([
        'cerobong_id' => $this->cerobong->id,
        'code' => 'CO',
        'parameter_code' => 'CO',
        'legacy_normalization_enabled' => false,
        'normalize' => null,
        'adjust' => null,
        'constant' => 0,
        'correction' => false,
        'formula' => null,
    ]);

    $response = $this->postJson('/api/v1/collector/transform-batch', [
        'stack_id' => '1',
        'waktu' => '2026-03-16T10:05:00+07:00',
        'readings' => [
            'CO' => 0,
        ],
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('meta.transformation_status', 'failed')
        ->assertJsonPath('data.CO.value', 0)
        ->assertJsonPath('data.CO.value_normalisasi', null)
        ->assertJsonPath('data.CO.value_final', null)
        ->assertJsonPath('data.CO.transformation_status', 'failed');
});

test('collector transform endpoint keeps positive co readings operational', function () {
    Parameter::factory()->active()->create([
        'cerobong_id' => $this->cerobong->id,
        'code' => 'CO',
        'parameter_code' => 'CO',
        'legacy_normalization_enabled' => false,
        'normalize' => null,
        'adjust' => null,
        'constant' => 0,
        'correction' => false,
        'formula' => null,
    ]);

    $response = $this->postJson('/api/v1/collector/transform-batch', [
        'stack_id' => '1',
        'waktu' => '2026-03-16T10:10:00+07:00',
        'readings' => [
            'CO' => 71.6251907349,
        ],
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('meta.transformation_status', 'ok')
        ->assertJsonPath('data.CO.value', 71.6251907349)
        ->assertJsonPath('data.CO.transformation_status', 'ok');

    expect((float) $response->json('data.CO.value_final'))->toBe(71.625);
});

test('collector status endpoint exposes recent pipeline health', function () {
    $this->getJson('/api/v1/collector/status/1')
        ->assertOk()
        ->assertJsonPath('data.stack_id', '1')
        ->assertJsonPath('data.cerobong_code', 'CB001')
        ->assertJsonStructure([
            'success',
            'data' => [
                'stack_id',
                'cerobong_code',
                'transformation_status',
                'last_pipeline_at',
                'recent_rows' => [
                    'total',
                    'ok',
                    'failed',
                    'latest_row_at',
                ],
            ],
        ]);
});
