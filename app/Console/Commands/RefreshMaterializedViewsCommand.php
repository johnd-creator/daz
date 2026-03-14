<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RefreshMaterializedViewsCommand extends Command
{
    protected $signature = 'daz:refresh-mv 
                            {view? : View name (5min, hourly, daily, all)}
                            {--concurrently : Refresh concurrently without locking}';

    protected $description = 'Refresh materialized views for optimized performance';

    public function handle(): int
    {
        $view = $this->argument('view') ?? 'all';
        $concurrently = $this->option('concurrently');

        $this->info('Refreshing materialized views...');

        try {
            if ($view === 'all' || $view === '5min') {
                $this->refreshView('mv_trending_5min', $concurrently);
            }

            if ($view === 'all' || $view === 'hourly') {
                $this->refreshView('mv_hourly_avg', $concurrently);
            }

            if ($view === 'all' || $view === 'daily') {
                $this->refreshView('mv_daily_avg', $concurrently);
            }

            $this->info('✅ Materialized views refreshed successfully!');

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $this->error("❌ Failed to refresh views: {$e->getMessage()}");

            return Command::FAILURE;
        }
    }

    private function refreshView(string $viewName, bool $concurrently): void
    {
        $this->line("  Refreshing {$viewName}...");

        $sql = $concurrently
            ? "REFRESH MATERIALIZED VIEW CONCURRENTLY {$viewName}"
            : "REFRESH MATERIALIZED VIEW {$viewName}";

        $startTime = microtime(true);

        DB::connection('pgsql_qdb')->statement($sql);

        $duration = round((microtime(true) - $startTime) * 1000, 2);

        $this->line("  ✓ {$viewName} refreshed in {$duration}ms");
    }
}
