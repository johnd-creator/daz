<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // ==================================================
        // MATERIALIZED VIEWS FOR PERFORMANCE
        // ==================================================
        // KONSEP: Pre-compute aggregations untuk super fast queries
        // Materialized views = Cached query results di database level
        // Refresh: Manual atau scheduled (setiap jam)
        // ==================================================

        DB::connection('pgsql_qdb')->statement('DROP VIEW IF EXISTS v_latest_data');
        DB::connection('pgsql_qdb')->statement('
            -- ==================================================
            -- 1. LATEST DATA VIEW (All Parameters)
            -- ==================================================
            -- KONSEP: 1 baris per parameter per cerobong (data terbaru)
            -- Use case: Dashboard realtime queries
            -- Performance: Direct SELECT tanpa perlu ORDER BY + LIMIT
            
            CREATE OR REPLACE VIEW v_latest_data AS
            SELECT DISTINCT ON (parameter_code, stack_id)
                parameter_code,
                stack_id,
                value,
                value_normalisasi,
                value_correction,
                value_final,
                waktu
            FROM data_realtime
            ORDER BY parameter_code, stack_id, waktu DESC;
        ');

        // Materialized View: 5-Minute Aggregation
        // NOTE: 5-minute truncating requires complex arithmetic, skipping for now
        // Using hourly view instead which provides sufficient performance

        // Materialized View: Hourly Aggregation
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
        DB::connection('pgsql_qdb')->statement('CREATE INDEX idx_mv_hourly_composite ON mv_hourly_avg(waktu DESC, parameter_code, stack_id)');

        // Materialized View: Daily Aggregation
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
        DB::connection('pgsql_qdb')->statement('CREATE INDEX idx_mv_daily_composite ON mv_daily_avg(waktu DESC, parameter_code, stack_id)');

        // Analyze materialized views
        DB::connection('pgsql_qdb')->statement('ANALYZE mv_hourly_avg');
        DB::connection('pgsql_qdb')->statement('ANALYZE mv_daily_avg');
    }

    public function down(): void
    {
        DB::connection('pgsql_qdb')->statement('DROP VIEW IF EXISTS v_latest_data');
        DB::connection('pgsql_qdb')->statement('DROP MATERIALIZED VIEW IF EXISTS mv_trending_5min');
        DB::connection('pgsql_qdb')->statement('DROP MATERIALIZED VIEW IF EXISTS mv_hourly_avg');
        DB::connection('pgsql_qdb')->statement('DROP MATERIALIZED VIEW IF EXISTS mv_daily_avg');
    }
};
