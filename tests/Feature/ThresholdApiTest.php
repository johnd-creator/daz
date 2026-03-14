<?php

use App\Models\Cerobong;
use App\Models\Parameter;

use function Pest\Laravel\assertDatabaseHas;

beforeEach(function () {
    $this->cerobong = Cerobong::factory()->create();
});

test('threshold index exposes legacy threshold as critical threshold', function () {
    $parameter = Parameter::factory()->create([
        'cerobong_id' => $this->cerobong->id,
        'code' => 'SO2',
        'threshold' => 550,
        'warning_threshold' => null,
        'critical_threshold' => null,
        'maintenance_threshold' => null,
    ]);

    $response = $this->getJson('/api/v1/thresholds');

    $response->assertSuccessful()
        ->assertJsonFragment([
            'parameter_code' => $parameter->code,
            'warning' => null,
            'critical' => 550.0,
            'maintenance' => null,
        ]);
});

test('threshold update stores structured thresholds and syncs legacy threshold', function () {
    $parameter = Parameter::factory()->create([
        'cerobong_id' => $this->cerobong->id,
        'code' => 'NOX',
        'threshold' => 400,
    ]);

    $response = $this->putJson('/api/v1/thresholds/'.$parameter->code, [
        'warning' => 250,
        'critical' => 300,
        'maintenance' => 450,
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('data.thresholds.warning', 250.0)
        ->assertJsonPath('data.thresholds.critical', 300.0)
        ->assertJsonPath('data.thresholds.maintenance', 450.0);

    assertDatabaseHas('parameters', [
        'id' => $parameter->id,
        'warning_threshold' => 250,
        'critical_threshold' => 300,
        'maintenance_threshold' => 450,
        'threshold' => 300,
    ]);
});

test('threshold update accepts zero and explicit null values', function () {
    $parameter = Parameter::factory()->create([
        'cerobong_id' => $this->cerobong->id,
        'code' => 'PM',
        'threshold' => 150,
        'warning_threshold' => 50,
        'critical_threshold' => 150,
        'maintenance_threshold' => 200,
    ]);

    $response = $this->putJson('/api/v1/thresholds/'.$parameter->code, [
        'warning' => 0,
        'critical' => null,
        'maintenance' => null,
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('data.thresholds.warning', 0.0)
        ->assertJsonPath('data.thresholds.critical', null)
        ->assertJsonPath('data.thresholds.maintenance', null);

    assertDatabaseHas('parameters', [
        'id' => $parameter->id,
        'warning_threshold' => 0,
        'critical_threshold' => null,
        'maintenance_threshold' => null,
        'threshold' => null,
    ]);
});
