<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RefreshMaterializedViews extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'trending:refresh-views';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Refresh materialized views for trending performance (mv_hourly_avg, mv_daily_avg)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Refreshing materialized views for trending...');

        try {
            // Refresh mv_hourly_avg
            $this->info('Refreshing mv_hourly_avg...');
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
            $this->info('✓ mv_hourly_avg refreshed successfully');

            // Refresh mv_daily_avg
            $this->info('Refreshing mv_daily_avg...');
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
            $this->info('✓ mv_daily_avg refreshed successfully');

            // Analyze views
            $this->info('Analyzing views...');
            DB::connection('pgsql_qdb')->statement('ANALYZE mv_hourly_avg');
            DB::connection('pgsql_qdb')->statement('ANALYZE mv_daily_avg');
            $this->info('✓ Analysis complete');

            $this->newLine();
            $this->info('✅ All materialized views refreshed successfully!');
            
            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->error('Error refreshing materialized views: '.$e->getMessage());
            return self::FAILURE;
        }
    }
}
