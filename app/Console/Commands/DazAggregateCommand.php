<?php

namespace App\Console\Commands;

use App\Jobs\AggregateSensorData;
use Illuminate\Console\Command;

class DazAggregateCommand extends Command
{
    protected $signature = 'daz:aggregate {--force : Force aggregation regardless of schedule}';

    protected $description = 'Manually trigger sensor data aggregation';

    public function handle(): int
    {
        $this->info('Starting manual data aggregation...');

        $job = new AggregateSensorData;
        $job->handle();

        $this->info('✅ Data aggregation completed successfully!');

        return Command::SUCCESS;
    }
}
