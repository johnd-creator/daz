<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;

/**
 * Refresh Materialized Views via Web
 * 
 * This endpoint allows refreshing materialized views without artisan command
 * Useful when PostgreSQL driver is not available in CLI but available in web context
 */
Route::get('/admin/trending/refresh-views', function () {
    try {
        $results = [];
        
        // Refresh mv_hourly_avg
        DB::connection('pgsql_qdb')->statement('DROP MATERIALIZED VIEW IF EXISTS mv_hourly_avg');
        
        DB::connection('pgsql_qdb')->statement('
            CREATE MATERIALIZED VIEW mv_hourly_avg AS
            SELECT
                DATE_TRUNC(\'hour\', waktu) AS waktu,
                parameter_code,
                stack_id,
                AVG(value_final) AS avg_value,
                MIN(value_final) AS min_value,
                MAX(value_final) AS max_value,
                STDDEV(value_final) AS stddev_value,
                COUNT(*) AS count
            FROM data_realtime
            WHERE waktu > NOW() - INTERVAL \'90 days\'
            GROUP BY 1, 2, 3
        ');
        
        DB::connection('pgsql_qdb')->statement('CREATE INDEX IF NOT EXISTS idx_mv_hourly_composite ON mv_hourly_avg(waktu DESC, parameter_code, stack_id)');
        $results[] = 'mv_hourly_avg refreshed successfully';

        // Refresh mv_daily_avg
        DB::connection('pgsql_qdb')->statement('DROP MATERIALIZED VIEW IF EXISTS mv_daily_avg');
        
        DB::connection('pgsql_qdb')->statement('
            CREATE MATERIALIZED VIEW mv_daily_avg AS
            SELECT
                DATE(waktu) AS waktu,
                parameter_code,
                stack_id,
                AVG(value_final) AS avg_value,
                MIN(value_final) AS min_value,
                MAX(value_final) AS max_value,
                STDDEV(value_final) AS stddev_value,
                COUNT(*) AS count
            FROM data_realtime
            WHERE waktu > NOW() - INTERVAL \'365 days\'
            GROUP BY 1, 2, 3
        ');
        
        DB::connection('pgsql_qdb')->statement('CREATE INDEX IF NOT EXISTS idx_mv_daily_composite ON mv_daily_avg(waktu DESC, parameter_code, stack_id)');
        $results[] = 'mv_daily_avg refreshed successfully';

        // Analyze
        DB::connection('pgsql_qdb')->statement('ANALYZE mv_hourly_avg');
        DB::connection('pgsql_qdb')->statement('ANALYZE mv_daily_avg');
        $results[] = 'Views analyzed successfully';

        return response()->json([
            'success' => true,
            'message' => 'Materialized views refreshed successfully',
            'results' => $results
        ]);
        
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Error refreshing views',
            'error' => $e->getMessage()
        ], 500);
    }
})->name('admin.trending.refresh-views');
