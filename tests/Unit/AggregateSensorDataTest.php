<?php

use App\Jobs\AggregateSensorData;
use App\Jobs\SendDataToCEMS;
use App\Models\Cerobong;
use App\Models\Config;
use App\Models\Parameter;
use App\Models\SensorData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schedule;

use function Pest\Laravel\assertDatabaseHas;

beforeEach(function () {
    Config::updateOrCreate(
        ['key' => 'interval_minutes'],
        [
            'value' => '5',
            'type' => 'integer',
            'group' => 'sensor',
            'is_encrypted' => false,
        ]
    );

    Config::updateOrCreate(
        ['key' => 'cems_url'],
        [
            'value' => 'http://192.168.198.22/cems/sandbox/index.php',
            'type' => 'string',
            'group' => 'cems',
            'is_encrypted' => false,
        ]
    );
});

test('aggregate sensor data job creates sensor data records', function () {
    $cerobong = Cerobong::factory()->create([
        'code' => 'CB001',
        'stack_id' => '1',
        'status' => 'active',
    ]);

    Parameter::factory()->create([
        'code' => 'SO2',
        'cerobong_id' => $cerobong->id,
    ]);

    DB::connection('pgsql_qdb')->table('data_realtime')->insert([
        [
            'parameter_code' => 'SO2',
            'stack_id' => '1',
            'value' => 150.00,
            'value_normalisasi' => 150.00,
            'value_correction' => 0.00,
            'value_final' => 150.00,
            'waktu' => now()->subMinutes(3),
            'created_at' => now(),
        ],
        [
            'parameter_code' => 'SO2',
            'stack_id' => '1',
            'value' => 152.00,
            'value_normalisasi' => 152.00,
            'value_correction' => 0.00,
            'value_final' => 152.00,
            'waktu' => now()->subMinutes(2),
            'created_at' => now(),
        ],
        [
            'parameter_code' => 'SO2',
            'stack_id' => '1',
            'value' => 148.00,
            'value_normalisasi' => 148.00,
            'value_correction' => 0.00,
            'value_final' => 148.00,
            'waktu' => now()->subMinute(),
            'created_at' => now(),
        ],
    ]);

    $job = new AggregateSensorData;
    $job->handle();

    assertDatabaseHas('sensor_data', [
        'parameter_code' => 'SO2',
        'stack_id' => '1',
    ]);
});

test('send data to cems job marks records as sent', function () {
    Http::fake([
        '192.168.198.22/*' => Http::response(['success' => true], 200),
    ]);

    $cerobong = Cerobong::factory()->create([
        'code' => 'CB001',
        'stack_id' => '1',
        'send_to_klhk' => true,
    ]);

    SensorData::create([
        'parameter_code' => 'SO2',
        'stack_id' => '1',
        'avg_value' => 150.00,
        'min_value' => 148.00,
        'max_value' => 152.00,
        'count' => 3,
        'waktu' => now()->subMinutes(5),
        'sent_to_cems' => false,
    ]);

    $job = new SendDataToCEMS;
    $job->handle();

    assertDatabaseHas('sensor_data', [
        'parameter_code' => 'SO2',
        'stack_id' => '1',
        'sent_to_cems' => true,
        'sent_to_klhk' => 'pending',
    ]);
});

test('scheduler dispatches aggregate job every five minutes', function () {
    $schedule = Schedule::getEvents();

    $aggregateSchedule = collect($schedule)->first(function ($event) {
        return str_contains($event->description, 'Aggregate sensor data');
    });

    expect($aggregateSchedule)->not->toBeNull();
    expect($aggregateSchedule->expression)->toBe('*/5 * * * *');
});

test('scheduler dispatches send cems job every five minutes', function () {
    $schedule = Schedule::getEvents();

    $sendCemsSchedule = collect($schedule)->first(function ($event) {
        return str_contains($event->description, 'Send aggregated data to CEMS');
    });

    expect($sendCemsSchedule)->not->toBeNull();
    expect($sendCemsSchedule->expression)->toBe('*/5 * * * *');
});
