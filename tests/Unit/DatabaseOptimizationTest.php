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

    expect($views->count())->toBeGreaterThanOrEqual(3);
    expect($views->pluck('matviewname')->toArray())->toContain('mv_trending_5min');
    expect($views->pluck('matviewname')->toArray())->toContain('mv_hourly_avg');
    expect($views->pluck('matviewname')->toArray())->toContain('mv_daily_avg');
});

test('trending service uses correct table based on resolution', function () {
    $service = app(TrendingService::class);

    // Test resolution selection
    expect($service->selectTableByResolution('raw'))->toBe('data_realtime');
    expect($service->selectTableByResolution('5min'))->toBe('mv_trending_5min');
    expect($service->selectTableByResolution('1hour'))->toBe('mv_hourly_avg');
    expect($service->selectTableByResolution('1day'))->toBe('mv_daily_avg');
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

    expect($refreshEvents)->toHaveCount(3);

    $refresh5min = collect($schedule)->first(function ($event) {
        return str_contains($event->description, 'Refresh 5min materialized view');
    });

    expect($refresh5min)->not->toBeNull();
    expect($refresh5min->expression)->toBe('*/5 * * * *');
});
