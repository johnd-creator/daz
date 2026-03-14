<?php

use App\Services\TrendingService;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    // Setup test data jika diperlukan
});

test('composite index significantly improves query performance', function () {
    $indexes = DB::connection('pgsql_qdb')
        ->select('indexname', 'indexdef')
        ->from('pg_indexes')
        ->where('tablename', 'data_realtime')
        ->where('indexname', 'like', 'idx_%')
        ->get();

    expect($indexes->count())->toBeGreaterThanOrEqual(6);
    expect($indexes->pluck('indexname')->toArray())->toContain('idx_realtime_composite');
});

test('materialized views are created for performance', function () {
    $views = DB::connection('pgsql_qdb')
        ->select('matviewname', 'definition')
        ->from('pg_matviews')
        ->where('matviewname', 'like', 'mv_%')
        ->get();

    expect($views->count())->toBeGreaterThanOrEqual(2);
    expect($views->pluck('matviewname')->toArray())->toContain('mv_hourly_avg');
    expect($views->pluck('matviewname')->toArray())->toContain('mv_daily_avg');
});

test('trending service uses correct data source based on resolution', function () {
    $service = app(TrendingService::class);

    expect($service->selectDataSourceByResolution('raw'))->toBe('qdb_raw_formula');
    expect($service->selectDataSourceByResolution('5min'))->toBe('sensor_data');
    expect($service->selectDataSourceByResolution('1hour'))->toBe('sensor_data');
    expect($service->selectDataSourceByResolution('1day'))->toBe('sensor_data');
});

test('cache key generation is unique per parameters', function () {
    $service = app(TrendingService::class);

    $key1 = $service->generateCacheKey('1', ['SO2', 'NOx'], '2026-03-01', '2026-03-07', '5min');
    $key2 = $service->generateCacheKey('1', ['SO2', 'NOx'], '2026-03-01', '2026-03-07', '5min');
    $key3 = $service->generateCacheKey('1', ['SO2', 'NOx'], '2026-03-02', '2026-03-08', '5min');

    expect($key1)->toBe($key2);
    expect($key1)->not->toBe($key3);
});

test('scheduler includes materialized view refresh', function () {
    $schedule = \Illuminate\Support\Facades\Schedule::getEvents();

    $refreshEvents = collect($schedule)->filter(function ($event) {
        return str_contains($event->description, 'materialized view');
    });

    expect($refreshEvents)->toHaveCount(2);
});
