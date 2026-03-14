<?php

use App\Http\Controllers\Api\V1\CollectorPipelineController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\TrendingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to "api" middleware group. Enjoy building your API!
|
*/

/*
KONSEP: API Routes untuk DAZ (DAS Modernisasi)
Struktur: /api/v1/{resource}
Authentication: Belum diimplementasikan (experimental)
*/

// ==================================================
// SENSOR DATA ENDPOINTS
// ==================================================
// KONSEP: Endpoints untuk mengambil data sensor dari PostgreSQL qdb
// Data flow: PostgreSQL qdb -> Laravel API -> Frontend (Vue 3)

Route::prefix('v1')->group(function () {

    // ==================================================
    // DASHBOARD ENDPOINTS
    // ==================================================
    // KONSEP: Overview data untuk halaman dashboard

    // Dashboard Summary
    // KONSEP: Ringkasan data untuk menampilkan di halaman dashboard utama
    // Returns: Metadata cerobong + parameter untuk initial load
    Route::get('/dashboard/summary', [DashboardController::class, 'summary']);

    // Dashboard Live Readings
    // KONSEP: Nilai sensor real-time + status ringkas untuk polling frontend
    Route::get('/dashboard/live', [DashboardController::class, 'live']);

    // Dashboard Realtime
    // KONSEP: Data real-time lengkap untuk dashboard
    // Returns: Latest data untuk semua cerobong dan parameter
    Route::get('/dashboard/realtime', [DashboardController::class, 'realtime']);

    // Dashboard Status
    // KONSEP: Status sistem (cerobong active/maintenance, parameter alerts)
    // Returns: Health check, cerobong status, threshold violations
    Route::get('/dashboard/status', [DashboardController::class, 'status']);

    // Dashboard Raw Data
    // KONSEP: Raw vs corrected values for comparison
    // Returns: Both value and value_final for all parameters
    Route::get('/dashboard/raw', [DashboardController::class, 'raw']);

    // Dashboard Sparkline Data
    // KONSEP: Historical data for sparkline charts on dashboard
    // Returns: Time series data for multiple parameters over N minutes
    // Query params: stack_id, parameters[], minutes (default: 10), resolution (raw/5min)
    Route::get('/dashboard/sparkline', [DashboardController::class, 'sparklineData']);

    // Collector Transformation Pipeline
    Route::post('/collector/transform-batch', [CollectorPipelineController::class, 'transformBatch']);
    Route::get('/collector/status/{stackId}', [CollectorPipelineController::class, 'status']);

    // ==================================================
    // TRENDING/GRAPHING ENDPOINTS (OPTIMIZED!)
    // ==================================================
    // KONSEP: Endpoint khusus untuk trending chart dengan query optimasi
    // Performance Target: < 2 detik untuk 1 tahun data!
    // Key: Composite index + materialized views

    // Trending Data (Main Endpoint)
    // KONSEP: Ambil data trending untuk grafik
    // Query params:
    //   - cerobong_id (required)
    //   - parameters[] (required) - array: ['SO2', 'NOx', 'O2', 'PM']
    //   - from (required) - start datetime
    //   - to (required) - end datetime
    //   - resolution (optional) - raw, 5min, 1hour, 1day
    //   - cache (optional) - true/false (default: true, cache 5 min)
    // Use case: Grafik garis, area, bar chart
    // Performance: Gunakan cache jika data tidak berubah
    Route::get('/trending/options', [TrendingController::class, 'options']);
    Route::get('/trending/data', [TrendingController::class, 'index']);

    // Trending Compare
    // KONSEP: Bandingkan 2 periode waktu
    // Query params:
    //   - cerobong_id, parameters
    //   - period1_start, period1_end
    //   - period2_start, period2_end
    // Use case: Compare performance bulan ini vs bulan lalu
    Route::get('/trending/compare', [TrendingController::class, 'compare']);

    // Trending Statistics
    // KONSEP: Statistical summary (min, max, avg, percentile)
    // Returns: Calculated statistics for given period
    Route::get('/trending/statistics', [TrendingController::class, 'statistics']);

    // ==================================================
    // PARAMETER MANAGEMENT ENDPOINTS
    // ==================================================
    // KONSEP: CRUD operations untuk konfigurasi parameter
    // Use case: Admin mengatur threshold, formula, dan adjustment

    // Parameter CRUD
    Route::apiResource('parameters', \App\Http\Controllers\Api\V1\ParameterController::class);

    // Additional Parameter Operations
    Route::get('/parameters/by-cerobong/{cerobongId}', [\App\Http\Controllers\Api\V1\ParameterController::class, 'byCerobong']);
    Route::get('/parameters/active/by-cerobong/{cerobongId}', [\App\Http\Controllers\Api\V1\ParameterController::class, 'getActiveByCerobong']);
    Route::patch('/parameters/{parameter}/formula', [\App\Http\Controllers\Api\V1\ParameterController::class, 'updateFormula']);
    Route::post('/parameters/{id}/test-formula', [\App\Http\Controllers\Api\V1\ParameterController::class, 'testFormula']);
    Route::post('/parameters/bulk-update-status', [\App\Http\Controllers\Api\V1\ParameterController::class, 'bulkUpdateStatus']);
    Route::post('/parameters/{id}/duplicate', [\App\Http\Controllers\Api\V1\ParameterController::class, 'duplicate']);

    // Formula Management Endpoints
    Route::post('/parameters/validate-formula', [\App\Http\Controllers\Api\V1\ParameterController::class, 'validateFormula']);
    Route::get('/parameters/{id}/preview-formula', [\App\Http\Controllers\Api\V1\ParameterController::class, 'previewFormula']);
    Route::get('/parameters/{id}/formula-history', [\App\Http\Controllers\Api\V1\ParameterController::class, 'formulaHistory']);
    Route::post('/parameters/{id}/rollback-formula', [\App\Http\Controllers\Api\V1\ParameterController::class, 'rollbackFormula']);

    // ==================================================
    // CEROBONG MANAGEMENT ENDPOINTS
    // ==================================================
    // KONSEP: CRUD operations untuk konfigurasi cerobong
    // Use case: Admin mengatur cerobong, maintenance, KLHK export

    // Cerobong CRUD
    Route::apiResource('cerobongs', \App\Http\Controllers\Api\V1\CerobongController::class);

    // Cerobong Status Management
    Route::patch('/cerobongs/{id}/status', [\App\Http\Controllers\Api\V1\CerobongController::class, 'updateStatus']);
    Route::patch('/cerobongs/{id}/toggle-maintenance', [\App\Http\Controllers\Api\V1\CerobongController::class, 'toggleMaintenance']);
    Route::patch('/cerobongs/{id}/toggle-klhk', [\App\Http\Controllers\Api\V1\CerobongController::class, 'toggleKlhk']);

    // ==================================================
    // THRESHOLD MANAGEMENT ENDPOINTS
    // ==================================================
    // KONSEP: Management threshold untuk semua parameter
    // Use case: Admin mengatur warning, critical, maintenance thresholds

    // Threshold Endpoints
    Route::get('/thresholds', [\App\Http\Controllers\Api\V1\ThresholdsController::class, 'index']);
    Route::get('/thresholds/{parameter_code}', [\App\Http\Controllers\Api\V1\ThresholdsController::class, 'show']);
    Route::put('/thresholds/{parameter_code}', [\App\Http\Controllers\Api\V1\ThresholdsController::class, 'update']);
    Route::post('/thresholds/batch', [\App\Http\Controllers\Api\V1\ThresholdsController::class, 'batchUpdate']);

    // ==================================================
    // REPORTS ENDPOINTS
    // ==================================================
    // KONSEP: Generate dan export reports
    // Use case: User generate daily, monthly, violation reports dan export data

    // Report Generation
    Route::get('/reports/daily', [\App\Http\Controllers\Api\V1\ReportsController::class, 'daily']);
    Route::get('/reports/monthly', [\App\Http\Controllers\Api\V1\ReportsController::class, 'monthly']);
    Route::get('/reports/violations', [\App\Http\Controllers\Api\V1\ReportsController::class, 'violations']);

    // Data Export
    Route::get('/reports/export/csv', [\App\Http\Controllers\Api\V1\ReportsController::class, 'exportCsv']);
    Route::get('/reports/export/excel', [\App\Http\Controllers\Api\V1\ReportsController::class, 'exportExcel']);

});
