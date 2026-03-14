<?php

namespace App\Console\Commands;

use App\Jobs\SendDataToCEMS;
use Illuminate\Console\Command;

class DazSendCemsCommand extends Command
{
    protected $signature = 'daz:send-cems {--all : Send all unsent data including old data}';

    protected $description = 'Manually send aggregated data to CEMS server';

    public function handle(): int
    {
        $this->info('Starting data transfer to CEMS...');

        $job = new SendDataToCEMS;
        $job->handle();

        $this->info('✅ Data transfer to CEMS completed!');

        return Command::SUCCESS;
    }
}
