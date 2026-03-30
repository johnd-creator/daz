<?php

use App\Models\Cerobong;
use App\Models\Parameter;
use App\Models\ParameterFormulaHistory;
use App\Models\User;

use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\patchJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->cerobong = Cerobong::factory()->create();
    $this->parameter = Parameter::factory()->create([
        'cerobong_id' => $this->cerobong->id,
        'code' => 'SO2',
        'name' => 'Sulfur Dioxide',
        'threshold' => 500,
        'unit' => 'mg/Nm3',
        'normalize' => null,
        'adjust' => null,
        'constant' => null,
        'correction' => false,
        'formula' => null,
    ]);
});

test('user can update parameter formulas', function () {
    $response = patchJson('/api/v1/parameters/'.$this->parameter->id.'/formula', [
        'normalize' => '$value * 0.95',
        'adjust' => '$value + 10',
        'constant' => 5,
        'correction' => true,
        'formula' => '$value * 1.1',
        'modbus_address' => '3150',
        'modbus_datatype' => 'float32',
        'modbus_register_type' => 'holding',
        'modbus_word_order' => 'big',
        'modbus_byte_order' => 'big',
        'modbus_address_base' => 1,
        'modbus_zero_based' => false,
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('success', true);

    assertDatabaseHas('parameters', [
        'id' => $this->parameter->id,
        'normalize' => '$value * 0.95',
        'adjust' => '$value + 10',
        'constant' => 5,
        'correction' => true,
        'formula' => '$value * 1.1',
        'modbus_address' => '3150',
        'modbus_datatype' => 'float32',
        'modbus_register_type' => 'holding',
        'modbus_word_order' => 'big',
        'modbus_byte_order' => 'big',
        'modbus_address_base' => 1,
        'modbus_zero_based' => false,
    ]);
});

test('parameter index can filter by stack id and returns modbus metadata', function () {
    $otherCerobong = Cerobong::factory()->create([
        'stack_id' => '999',
    ]);

    Parameter::factory()->create([
        'cerobong_id' => $otherCerobong->id,
        'code' => 'NOx',
        'modbus_address' => '3112',
        'modbus_datatype' => 'float32',
        'modbus_register_type' => 'holding',
        'modbus_word_order' => 'little',
        'modbus_byte_order' => 'big',
        'modbus_address_base' => 1,
        'modbus_zero_based' => false,
    ]);

    $this->parameter->update([
        'status' => 'active',
        'modbus_address' => '3150',
        'modbus_datatype' => 'float32',
        'modbus_register_type' => 'holding',
        'modbus_word_order' => 'big',
        'modbus_byte_order' => 'big',
        'modbus_address_base' => 1,
        'modbus_zero_based' => false,
    ]);

    $response = $this->getJson('/api/v1/parameters?status=active&stack_id='.$this->cerobong->stack_id);

    $response
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.code', 'SO2')
        ->assertJsonPath('data.0.modbus_address', '3150')
        ->assertJsonPath('data.0.modbus_datatype', 'float32')
        ->assertJsonPath('data.0.modbus_register_type', 'holding')
        ->assertJsonPath('data.0.modbus_word_order', 'big')
        ->assertJsonPath('data.0.modbus_byte_order', 'big')
        ->assertJsonPath('data.0.modbus_address_base', 1)
        ->assertJsonPath('data.0.modbus_zero_based', false)
        ->assertJsonPath('data.0.cerobong.stack_id', $this->cerobong->stack_id);
});

test('formula history is tracked when formulas are updated', function () {
    $this->parameter->update([
        'normalize' => '$value * 1',
        'adjust' => null,
        'constant' => 0,
    ]);

    patchJson('/api/v1/parameters/'.$this->parameter->id.'/formula', [
        'normalize' => '$value * 0.9',
        'adjust' => '$value + 10',
    ]);

    assertDatabaseHas('parameter_formula_history', [
        'parameter_id' => $this->parameter->id,
        'normalize' => '$value * 1',
    ]);
});

test('full parameter update still requires complete payload', function () {
    $response = putJson('/api/v1/parameters/'.$this->parameter->id, [
        'normalize' => '$value * 0.95',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['code', 'name', 'unit', 'status', 'cerobong_id']);
});

test('user can validate formula syntax', function () {
    $response = postJson('/api/v1/parameters/validate-formula', [
        'formula' => '$value * 0.95 + 10',
        'formula_type' => 'normalize',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'valid' => true,
        ]);
});

test('validation returns errors for invalid formula', function () {
    $response = postJson('/api/v1/parameters/validate-formula', [
        'formula' => '$value * ( + 10', // Unbalanced parentheses
        'formula_type' => 'normalize',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'valid' => false,
        ]);

    $data = $response->json();
    expect($data['errors'])->not->toBeEmpty();
});

test('validation rejects dangerous functions', function () {
    $response = postJson('/api/v1/parameters/validate-formula', [
        'formula' => 'eval("malicious")',
        'formula_type' => 'normalize',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'valid' => false,
        ]);

    $data = $response->json();
    expect($data['errors'])->toContain('Dangerous content detected: eval is not allowed');
});

test('user can test formula with sample value', function () {
    $this->parameter->update([
        'normalize' => '$value * 0.95',
        'adjust' => '$value + 10',
    ]);

    $response = postJson('/api/v1/parameters/'.$this->parameter->id.'/test-formula', [
        'value' => 100,
        'context' => ['O2' => 7],
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'original' => 100,
        ]);

    $data = $response->json();
    // 100 * 0.95 = 95 → 95 + 10 = 105
    expect($data['result'])->toBe(105.0);
});

test('user can preview formula impact on historical data', function () {
    // Create some test data in PostgreSQL would go here
    // For now, just test the endpoint exists

    $response = $this->get('/api/v1/parameters/'.$this->parameter->id.'/preview-formula?sample_size=50');

    $response->assertStatus(200);
});

test('user can get formula change history', function () {
    // Create some history
    $this->parameter->update(['normalize' => '$value * 1']);
    $this->parameter->update(['normalize' => '$value * 0.9']);

    $response = $this->get('/api/v1/parameters/'.$this->parameter->id.'/formula-history');

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
        ]);

    $data = $response->json();
    expect($data['data'])->toBeArray();
    expect($data['data'])->not->toBeEmpty();
});

test('user can rollback to previous formula version', function () {
    // Create initial state
    $this->parameter->update([
        'normalize' => '$value * 1',
        'adjust' => null,
    ]);

    // Get the history ID
    $historyEntry = ParameterFormulaHistory::where('parameter_id', $this->parameter->id)
        ->latest()
        ->first();

    // Update to new state
    $this->parameter->update([
        'normalize' => '$value * 0.9',
        'adjust' => '$value + 10',
    ]);

    // Rollback
    $response = postJson('/api/v1/parameters/'.$this->parameter->id.'/rollback-formula', [
        'history_id' => $historyEntry->id,
        'change_reason' => 'Test rollback',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
        ]);

    // Verify rollback
    $this->parameter->refresh();
    expect($this->parameter->normalize)->toBe('$value * 1');
    expect($this->parameter->adjust)->toBeNull();
});

test('rollback creates a new history entry', function () {
    // Create initial state
    $this->parameter->update(['normalize' => '$value * 1']);

    $historyEntry = ParameterFormulaHistory::where('parameter_id', $this->parameter->id)
        ->latest()
        ->first();

    $beforeCount = ParameterFormulaHistory::where('parameter_id', $this->parameter->id)->count();

    // Update and rollback
    $this->parameter->update(['normalize' => '$value * 0.9']);
    postJson('/api/v1/parameters/'.$this->parameter->id.'/rollback-formula', [
        'history_id' => $historyEntry->id,
    ]);

    $afterCount = ParameterFormulaHistory::where('parameter_id', $this->parameter->id)->count();

    expect($afterCount)->toBe($beforeCount + 2); // +1 for update, +1 for rollback
});

test('user can get parameters by cerobong', function () {
    $response = $this->get('/api/v1/parameters/by-cerobong/'.$this->cerobong->id);

    $response->assertStatus(200);
});

test('user can get active parameters by cerobong', function () {
    $response = $this->get('/api/v1/parameters/active/by-cerobong/'.$this->cerobong->id);

    $response->assertStatus(200);
});
