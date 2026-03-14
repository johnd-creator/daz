<?php

use App\Jobs\AggregateSensorData;
use App\Jobs\SendDataToCEMS;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new AggregateSensorData)->everyFiveMinutes()->description('Aggregate sensor data every 5 minutes');
Schedule::job(new SendDataToCEMS)->everyFiveMinutes()->description('Send aggregated data to CEMS every 5 minutes');
Schedule::call(fn () => Artisan::call('daz:refresh-mv', ['view' => '5min']))->everyFiveMinutes()->description('Refresh 5min materialized view');
Schedule::call(fn () => Artisan::call('daz:refresh-mv', ['view' => 'hourly']))->hourly()->description('Refresh hourly materialized view');
Schedule::call(fn () => Artisan::call('daz:refresh-mv', ['view' => 'daily']))->daily()->description('Refresh daily materialized view');
